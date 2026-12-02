<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineStockTransaction extends TenantModel
{
    use BelongsToFinancialYear;
    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_PURCHASE_RETURN = 'purchase_return';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_PRESCRIPTION = 'prescription';

    protected $fillable = [
        'medicine_id', 'medicine_batch_id', 'type', 'quantity',
        'quantity_before', 'quantity_after', 'reference_type', 'reference_id',
        'notes', 'created_by',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
