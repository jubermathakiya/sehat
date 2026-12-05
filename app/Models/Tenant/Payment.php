<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends TenantModel
{
    use BelongsToFinancialYear;

    public const SOURCE_TYPES = [
        'patient' => 'Individual patient',
        'company' => 'Company',
        'contractor' => 'Company contractor',
        'other' => 'Other',
    ];

    public const PAYMENT_MODES = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'cheque' => 'Cheque',
        'online' => 'Online',
    ];

    protected $fillable = [
        'payment_number', 'payment_date', 'coverage_month', 'source_type', 'patient_id', 'company_id',
        'contractor_id', 'payer_name', 'amount', 'allocated_amount', 'payment_mode',
        'reference_number', 'notes', 'created_by', 'financial_year',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'coverage_month' => 'date',
            'amount' => 'integer',
            'allocated_amount' => 'integer',
        ];
    }

    public function coverageMonthLabel(): ?string
    {
        return $this->coverage_month?->format('F Y');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sourceTypeLabel(): string
    {
        return self::SOURCE_TYPES[$this->source_type] ?? ucfirst((string) $this->source_type);
    }

    public function paymentModeLabel(): string
    {
        return self::PAYMENT_MODES[$this->payment_mode] ?? ucfirst(str_replace('_', ' ', (string) $this->payment_mode));
    }

    public function unallocatedAmount(): float
    {
        return max(0, round((float) $this->amount - (float) $this->allocated_amount, 2));
    }

    /**
     * Allocation status for patient-linked receipts.
     */
    public function allocationStatus(): string
    {
        if ($this->source_type === 'other') {
            return 'paid';
        }

        $amount = round((float) $this->amount, 2);
        $allocated = round((float) $this->allocated_amount, 2);

        if ($allocated <= 0) {
            return 'unallocated';
        }

        if ($allocated + 0.009 >= $amount) {
            return 'allocated';
        }

        return 'partial';
    }

    public function displayPayer(): string
    {
        if ($this->payer_name) {
            return $this->payer_name;
        }

        return match ($this->source_type) {
            'patient' => $this->patient?->name ?? 'Patient',
            'company' => $this->company?->name ?? 'Company',
            'contractor' => $this->contractor?->name ?? 'Contractor',
            default => 'Other',
        };
    }
}
