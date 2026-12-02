<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicinePurchaseReturn extends TenantModel
{
    use BelongsToFinancialYear;
    protected $fillable = [
        'supplier_id', 'medicine_purchase_id', 'return_number', 'return_date',
        'total_amount', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MedicineSupplier::class, 'supplier_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(MedicinePurchase::class, 'medicine_purchase_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicinePurchaseReturnItem::class, 'medicine_purchase_return_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
