<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineSupplierLedger extends TenantModel
{
    use BelongsToFinancialYear;
    protected $table = 'medicine_supplier_ledger';

    public const TYPE_OPENING = 'opening';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_RETURN = 'return';

    public const TYPE_CREDIT_NOTE = 'credit_note';

    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'supplier_id', 'entry_date', 'entry_type', 'debit', 'credit',
        'balance_after', 'reference_type', 'reference_id', 'description', 'created_by',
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MedicineSupplier::class, 'supplier_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
