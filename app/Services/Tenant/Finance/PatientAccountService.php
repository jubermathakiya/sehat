<?php

namespace App\Services\Tenant\Finance;

use App\Models\Tenant\Patient;
use App\Models\Tenant\PatientLedger;
use App\Models\Tenant\Payment;
use App\Models\Tenant\PaymentAllocation;
use App\Support\Amount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientAccountService
{
    /**
     * Sync patient charge amount into the ledger and outstanding balance.
     * Debit increases what the patient (or their company/contractor) owes.
     */
    public function syncCharge(Patient $patient, ?int $userId = null, ?string $entryDate = null): void
    {
        DB::connection('tenant')->transaction(function () use ($patient, $userId, $entryDate) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($patient->id);
            $targetCharges = Amount::cast($patient->charges ?? 0);
            $currentCharges = Amount::cast($patient->total_paid) + Amount::cast($patient->outstanding_balance);
            $diff = $targetCharges - $currentCharges;

            if ($diff === 0) {
                $this->refreshPaymentStatus($patient);

                return;
            }

            $balance = Amount::cast($patient->outstanding_balance) + $diff;
            if ($balance < 0) {
                // Charge reduced below already-paid amount → leave overpayment as credit (negative outstanding not used).
                // Cap outstanding at 0 and treat excess as already paid.
                $overpay = abs($balance);
                $patient->forceFill([
                    'total_paid' => max(0, Amount::cast($patient->total_paid) - $overpay),
                    'outstanding_balance' => 0,
                ])->save();
                $balance = 0;
            } else {
                $patient->forceFill([
                    'outstanding_balance' => $balance,
                ])->save();
            }

            PatientLedger::create([
                'patient_id' => $patient->id,
                'entry_date' => $entryDate ?: ($patient->registration_date?->toDateString() ?? now()->toDateString()),
                'entry_type' => PatientLedger::TYPE_CHARGE,
                'debit' => $diff > 0 ? $diff : 0,
                'credit' => $diff < 0 ? abs($diff) : 0,
                'balance_after' => $balance,
                'reference_type' => Patient::class,
                'reference_id' => $patient->id,
                'description' => $diff > 0 ? 'Patient charge' : 'Charge adjustment',
                'created_by' => $userId,
            ]);

            $this->refreshPaymentStatus($patient);
        });
    }

    /**
     * Apply a payment allocation to a patient account.
     */
    public function applyAllocation(PaymentAllocation $allocation, Payment $payment, ?int $userId = null): void
    {
        DB::connection('tenant')->transaction(function () use ($allocation, $payment, $userId) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($allocation->patient_id);
            $amount = Amount::cast($allocation->amount);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'allocations' => 'Allocation amount must be greater than zero.',
                ]);
            }

            $balance = max(0, (int) $patient->outstanding_balance - $amount);

            $patient->forceFill([
                'total_paid' => (int) $patient->total_paid + $amount,
                'outstanding_balance' => $balance,
            ])->save();

            PatientLedger::create([
                'patient_id' => $patient->id,
                'entry_date' => $payment->payment_date->toDateString(),
                'entry_type' => PatientLedger::TYPE_PAYMENT,
                'debit' => 0,
                'credit' => $amount,
                'balance_after' => $balance,
                'reference_type' => Payment::class,
                'reference_id' => $payment->id,
                'description' => 'Payment '.$payment->payment_number.' ('.$payment->paymentModeLabel().')',
                'created_by' => $userId,
            ]);

            $this->refreshPaymentStatus($patient);
        });
    }

    /**
     * Manual credit/debit adjustment on a patient account.
     *
     * @param  array{entry_date:string,entry_type:string,amount:float,description?:string}  $data
     */
    public function recordAdjustment(Patient $patient, array $data, ?int $userId = null): PatientLedger
    {
        return DB::connection('tenant')->transaction(function () use ($patient, $data, $userId) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($patient->id);
            $amount = Amount::cast($data['amount'] ?? 0);
            $type = $data['entry_type'];

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount must be a whole number greater than zero.',
                ]);
            }

            $isDebit = in_array($type, [PatientLedger::TYPE_CHARGE, PatientLedger::TYPE_ADJUSTMENT], true)
                && ($data['direction'] ?? 'debit') === 'debit';

            if ($type === PatientLedger::TYPE_CREDIT_NOTE || ($data['direction'] ?? '') === 'credit') {
                $isDebit = false;
                $type = $type === PatientLedger::TYPE_ADJUSTMENT
                    ? PatientLedger::TYPE_ADJUSTMENT
                    : PatientLedger::TYPE_CREDIT_NOTE;
            }

            if ($isDebit) {
                $balance = (int) $patient->outstanding_balance + $amount;
                $patient->forceFill([
                    'charges' => (int) ($patient->charges ?? 0) + $amount,
                    'outstanding_balance' => $balance,
                ])->save();
                $debit = $amount;
                $credit = 0;
            } else {
                $balance = max(0, (int) $patient->outstanding_balance - $amount);
                $patient->forceFill([
                    'outstanding_balance' => $balance,
                ])->save();
                $debit = 0;
                $credit = $amount;
            }

            $entry = PatientLedger::create([
                'patient_id' => $patient->id,
                'entry_date' => $data['entry_date'],
                'entry_type' => $type,
                'debit' => $debit,
                'credit' => $credit,
                'balance_after' => $balance,
                'reference_type' => Patient::class,
                'reference_id' => $patient->id,
                'description' => $data['description'] ?? ($isDebit ? 'Debit adjustment' : 'Credit adjustment'),
                'created_by' => $userId,
            ]);

            $this->refreshPaymentStatus($patient);

            return $entry;
        });
    }

    public function refreshPaymentStatus(Patient $patient): void
    {
        $charges = Amount::cast($patient->charges ?? 0);
        $outstanding = Amount::cast($patient->outstanding_balance);

        if ($charges <= 0 && $outstanding <= 0) {
            // Keep existing status for zero-charge patients.
            return;
        }

        $status = $outstanding <= 0 ? 'paid' : 'unpaid';
        if ($patient->payment_status !== $status) {
            $updates = ['payment_status' => $status];
            if ($status === 'unpaid') {
                $updates['payment_type'] = null;
            }
            $patient->forceFill($updates)->save();
        }
    }
}
