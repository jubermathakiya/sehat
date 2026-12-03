<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends TenantModel
{
    use BelongsToFinancialYear;
    public const RELATIONS = [
        'wife' => 'Wife',
        'husband' => 'Husband',
        'son' => 'Son',
        'daughter' => 'Daughter',
        'father' => 'Father',
        'mother' => 'Mother',
        'other' => 'Other',
    ];

    public const PAYMENT_STATUSES = [
        'paid' => 'Paid',
        'unpaid' => 'Unpaid',
    ];

    public const PAYMENT_TYPES = [
        'cash' => 'Cash',
        'online' => 'Online',
    ];

    protected $fillable = [
        'patient_code', 'name', 'gender', 'date_of_birth', 'mobile', 'email',
        'address', 'blood_group', 'allergies', 'company_id', 'contractor_id', 'charges',
        'total_paid', 'outstanding_balance',
        'payment_status', 'payment_type',
        'registration_date', 'parent_patient_id', 'family_relation', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'registration_date' => 'date',
            'charges' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'outstanding_balance' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_patient_id');
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(self::class, 'parent_patient_id')->orderBy('name');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function medicalHistories(): HasMany
    {
        return $this->hasMany(MedicalHistory::class)->latest('visit_date');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(PatientLedger::class)->latest('entry_date')->latest('id');
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function isFamilyHead(): bool
    {
        return $this->parent_patient_id === null;
    }

    public function isLocal(): bool
    {
        return $this->company_id === null && $this->contractor_id === null;
    }

    public static function defaultPaymentStatusForMode(?string $mode): string
    {
        return $mode === 'local' ? 'paid' : 'unpaid';
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst((string) $this->payment_status);
    }

    /**
     * Account settlement status derived from balances (paid / partial / unpaid).
     */
    public function accountStatus(): string
    {
        $outstanding = round((float) ($this->outstanding_balance ?? 0), 2);
        $paid = round((float) ($this->total_paid ?? 0), 2);

        if ($outstanding <= 0) {
            return 'paid';
        }

        if ($paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    public function paymentTypeLabel(): string
    {
        if (! $this->payment_type) {
            return '';
        }

        return self::PAYMENT_TYPES[$this->payment_type] ?? ucfirst((string) $this->payment_type);
    }

    public function registrationMode(): string
    {
        if ($this->isLocal()) {
            return 'local';
        }

        return $this->contractor_id ? 'contractor' : 'direct';
    }

    public function registrationModeLabel(): string
    {
        return match ($this->registrationMode()) {
            'local' => 'Local Patient',
            'contractor' => 'Company + Contractor',
            default => 'Company Patient',
        };
    }

    public function familyHead(): ?self
    {
        return $this->isFamilyHead() ? $this : $this->parent;
    }

    public function relationLabel(): string
    {
        if ($this->isFamilyHead()) {
            return 'Head of Family';
        }

        return self::RELATIONS[$this->family_relation] ?? ucfirst((string) $this->family_relation);
    }

    /**
     * True when assigning $parentId to this patient would create a cycle.
     */
    public static function wouldCreateCycle(?int $patientId, ?int $parentId): bool
    {
        if (! $parentId) {
            return false;
        }

        if ($patientId && (int) $patientId === (int) $parentId) {
            return true;
        }

        $current = static::withoutGlobalScope('financial_year')->find($parentId);
        $guard = 0;

        while ($current && $guard++ < 100) {
            if ($patientId && (int) $current->id === (int) $patientId) {
                return true;
            }
            $current = $current->parent_patient_id
                ? static::withoutGlobalScope('financial_year')->find($current->parent_patient_id)
                : null;
        }

        return false;
    }
}
