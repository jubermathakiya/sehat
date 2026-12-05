<?php

namespace App\Services\Tenant\Finance;

use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\Patient;
use App\Models\Tenant\Payment;
use App\Models\Tenant\PaymentAllocation;
use App\Support\Amount;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected PatientAccountService $accounts
    ) {}

    /**
     * Record an incoming payment with optional patient allocations.
     *
     * @param  array{
     *   payment_date:string,
     *   coverage_month?:string|null,
     *   source_type:string,
     *   patient_id?:int|null,
     *   company_id?:int|null,
     *   contractor_id?:int|null,
     *   payer_name?:string|null,
     *   amount:float|string,
     *   payment_mode:string,
     *   reference_number?:string|null,
     *   notes?:string|null,
     *   allocations?:array<int,array{patient_id:int,amount:float|string,notes?:string|null}>
     * }  $data
     */
    public function record(array $data, ?int $userId = null): Payment
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId) {
            $source = $data['source_type'];
            $amount = Amount::cast($data['amount'] ?? 0);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            $this->assertSource($data);

            $allocations = $this->normalizeAllocations($data, $amount);

            $coverageMonth = in_array($source, ['company', 'contractor'], true)
                ? ($data['coverage_month'] ?? null)
                : null;

            $payment = Payment::create([
                'payment_number' => CodeGenerator::paymentNumber(),
                'payment_date' => $data['payment_date'],
                'coverage_month' => $coverageMonth,
                'source_type' => $source,
                'patient_id' => $data['patient_id'] ?? null,
                'company_id' => $data['company_id'] ?? null,
                'contractor_id' => $data['contractor_id'] ?? null,
                'payer_name' => $data['payer_name'] ?? null,
                'amount' => $amount,
                'allocated_amount' => 0,
                'payment_mode' => $data['payment_mode'],
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $allocatedTotal = 0;
            foreach ($allocations as $row) {
                $allocation = PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'patient_id' => $row['patient_id'],
                    'amount' => $row['amount'],
                    'notes' => $row['notes'] ?? null,
                ]);

                $this->accounts->applyAllocation($allocation, $payment, $userId);
                $allocatedTotal += (int) $row['amount'];
            }

            $payment->forceFill([
                'allocated_amount' => $allocatedTotal,
            ])->save();

            // Keep patient payment_type in sync for individual payments.
            if ($source === 'patient' && ! empty($data['patient_id'])) {
                $patient = Patient::query()->find($data['patient_id']);
                if ($patient && $patient->payment_status === 'paid' && ! $patient->payment_type) {
                    $mode = $data['payment_mode'] === 'cash' ? 'cash' : 'online';
                    $patient->forceFill(['payment_type' => $mode])->save();
                }
            }

            return $payment->fresh(['patient', 'company', 'contractor', 'allocations.patient']);
        });
    }

    /**
     * Convenience: settle a patient's outstanding (or a given amount) as an individual payment.
     */
    public function recordPatientPayment(
        Patient $patient,
        int|float $amount,
        string $paymentDate,
        string $paymentMode,
        ?int $userId = null,
        ?string $reference = null,
        ?string $notes = null
    ): Payment {
        return $this->record([
            'payment_date' => $paymentDate,
            'source_type' => 'patient',
            'patient_id' => $patient->id,
            'amount' => $amount,
            'payment_mode' => $paymentMode,
            'reference_number' => $reference,
            'notes' => $notes,
            'allocations' => [
                [
                    'patient_id' => $patient->id,
                    'amount' => $amount,
                ],
            ],
        ], $userId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function assertSource(array $data): void
    {
        match ($data['source_type']) {
            'patient' => $this->requireExists(Patient::class, $data['patient_id'] ?? null, 'patient_id', 'Patient is required.'),
            'company' => $this->requireExists(Company::class, $data['company_id'] ?? null, 'company_id', 'Company is required.'),
            'contractor' => $this->requireExists(Contractor::class, $data['contractor_id'] ?? null, 'contractor_id', 'Contractor is required.'),
            'other' => null,
            default => throw ValidationException::withMessages([
                'source_type' => 'Invalid payment source.',
            ]),
        };
    }

    protected function requireExists(string $model, mixed $id, string $field, string $message): void
    {
        if (! $id || ! $model::query()->whereKey($id)->exists()) {
            throw ValidationException::withMessages([
                $field => $message,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{patient_id:int,amount:float,notes?:string|null}>
     */
    protected function normalizeAllocations(array $data, float $paymentAmount): array
    {
        $raw = $data['allocations'] ?? [];

        // Individual patient payment: auto-allocate full amount when allocations omitted.
        if (($data['source_type'] ?? '') === 'patient' && empty($raw) && ! empty($data['patient_id'])) {
            $raw = [[
                'patient_id' => (int) $data['patient_id'],
                'amount' => $paymentAmount,
            ]];
        }

        if (($data['source_type'] ?? '') === 'other' && empty($raw)) {
            return [];
        }

        $normalized = [];
        $total = 0;

        foreach ($raw as $index => $row) {
            $patientId = (int) ($row['patient_id'] ?? 0);
            $amount = Amount::cast($row['amount'] ?? 0);

            if ($patientId <= 0 || $amount <= 0) {
                continue;
            }

            $patient = Patient::query()->find($patientId);
            if (! $patient) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.patient_id" => 'Invalid patient selected for allocation.',
                ]);
            }

            if (($data['source_type'] ?? '') === 'company'
                && (int) $patient->company_id !== (int) ($data['company_id'] ?? 0)) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.patient_id" => 'Patient does not belong to the selected company.',
                ]);
            }

            if (($data['source_type'] ?? '') === 'contractor'
                && (int) $patient->contractor_id !== (int) ($data['contractor_id'] ?? 0)) {
                throw ValidationException::withMessages([
                    "allocations.{$index}.patient_id" => 'Patient does not belong to the selected contractor.',
                ]);
            }

            $normalized[] = [
                'patient_id' => $patientId,
                'amount' => $amount,
                'notes' => $row['notes'] ?? null,
            ];
            $total += $amount;
        }

        if (in_array($data['source_type'] ?? '', ['company', 'contractor'], true) && $normalized === []) {
            throw ValidationException::withMessages([
                'allocations' => 'Allocate this payment to at least one patient.',
            ]);
        }

        if ($total > $paymentAmount) {
            throw ValidationException::withMessages([
                'allocations' => 'Allocated amount cannot exceed the payment amount.',
            ]);
        }

        return $normalized;
    }
}
