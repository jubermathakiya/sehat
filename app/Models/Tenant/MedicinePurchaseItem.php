<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicinePurchaseItem extends TenantModel
{
    protected $fillable = [
        'medicine_purchase_id', 'medicine_id', 'serial_number', 'medicine_name',
        'hsn_code', 'pack_size', 'manufacturer', 'mrp', 'batch_number', 'expiry_date',
        'quantity', 'free_quantity', 'purchase_rate', 'discount_percent', 'gst_percent',
        'line_amount', 'create_medicine', 'match_confidence',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'mrp' => 'decimal:2',
            'purchase_rate' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'gst_percent' => 'decimal:2',
            'line_amount' => 'decimal:2',
            'create_medicine' => 'boolean',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(MedicinePurchase::class, 'medicine_purchase_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function stockUnits(): int
    {
        return (int) $this->quantity + (int) $this->free_quantity;
    }
}
