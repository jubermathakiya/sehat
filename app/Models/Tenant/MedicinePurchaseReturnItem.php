<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicinePurchaseReturnItem extends TenantModel
{
    protected $fillable = [
        'medicine_purchase_return_id', 'medicine_id', 'medicine_batch_id',
        'quantity', 'rate', 'amount',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(MedicinePurchaseReturn::class, 'medicine_purchase_return_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }
}
