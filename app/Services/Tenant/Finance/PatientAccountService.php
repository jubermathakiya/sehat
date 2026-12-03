<?php

namespace App\Services\Tenant\Finance;

use App\Models\Tenant\Patient;
use App\Models\Tenant\PatientLedger;
use App\Models\Tenant\Payment;
use App\Models\Tenant\PaymentAllocation;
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
            $targetCharges = round((float) ($patient->charges ?? 0), 2);
            $currentCharges = round((float) $patient->total_paid + (float) $patient->outstanding_balance, 2);
            $diff = round($targetCharges - $currentCharges, 2);

            if (abs($diff) < 0.01) {
                $this->refreshPaymentStatus($patient);

                return;
            }

            $balance = round((float) $patient->outstanding_balance + $diff, 2);
            if ($balance < 0) {
                // Charge reduced below already-paid amount → leave overpayment as credit (negative outstanding not used).
                // Cap outstanding at 0 and treat excess as already paid.
                $overpay = abs($balance);
                $patient->forceFill([
                    'total_paid' => max(0, round((float) $patient->total_paid - $overpay, 2)),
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
            $amount = round((float) $allocation->amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'allocations' => 'Allocation amount must be greater than zero.',
                ]);
            }

            $balance = max(0, round((float) $patient->outstanding_balance - $amount, 2));

            $patient->forceFill([
                'total_paid' => round((float) $patient->total_paid + $amount, 2),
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
            $amount = round((float) $data['amount'], 2);
            $type = $data['entry_type'];

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount must be greater than zero.',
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
                $balance = round((float) $patient->outstanding_balance + $amount, 2);
                $patient->forceFill([
                    'charges' => round((float) ($patient->charges ?? 0) + $amount, 2),
                    'outstanding_balance' => $balance,
                ])->save();
                $debit = $amount;
                $credit = 0;
            } else {
                $balance = max(0, round((float) $patient->outstanding_balance - $amount, 2));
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
        $charges = round((float) ($patient->charges ?? 0), 2);
        $outstanding = round((float) $patient->outstanding_balance, 2);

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
