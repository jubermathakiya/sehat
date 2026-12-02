<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineBatch extends TenantModel
{
    protected $fillable = [
        'medicine_id', 'supplier_id', 'medicine_purchase_item_id', 'batch_number',
        'expiry_date', 'mrp', 'purchase_rate', 'quantity_available', 'quantity_purchased', 'status',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'mrp' => 'decimal:2',
            'purchase_rate' => 'decimal:2',
        ];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MedicineSupplier::class, 'supplier_id');
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(MedicineStockTransaction::class, 'medicine_batch_id');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function expiresWithinDays(int $days): bool
    {
        if (! $this->expiry_date || $this->isExpired()) {
            return false;
        }

        return $this->expiry_date->lte(now()->addDays($days));
    }
}
