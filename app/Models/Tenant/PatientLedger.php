<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientLedger extends TenantModel
{
    use BelongsToFinancialYear;

    public const TYPE_OPENING = 'opening';

    public const TYPE_CHARGE = 'charge';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_CREDIT_NOTE = 'credit_note';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const ENTRY_TYPES = [
        self::TYPE_OPENING => 'Opening',
        self::TYPE_CHARGE => 'Charge',
        self::TYPE_PAYMENT => 'Payment',
        self::TYPE_CREDIT_NOTE => 'Credit note',
        self::TYPE_ADJUSTMENT => 'Adjustment',
    ];

    protected $fillable = [
        'patient_id', 'entry_date', 'entry_type', 'debit', 'credit',
        'balance_after', 'reference_type', 'reference_id', 'description', 'created_by',
        'financial_year',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function entryTypeLabel(): string
    {
        return self::ENTRY_TYPES[$this->entry_type] ?? ucfirst(str_replace('_', ' ', (string) $this->entry_type));
    }
}
