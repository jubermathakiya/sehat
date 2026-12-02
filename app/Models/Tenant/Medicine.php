<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends TenantModel
{
    protected $fillable = [
        'name', 'normalized_name', 'medicine_category_id', 'composition', 'manufacturer',
        'hsn_code', 'pack_size', 'gst_percent', 'unit', 'stock', 'reorder_level',
        'price', 'mrp', 'purchase_rate', 'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'purchase_rate' => 'decimal:2',
            'gst_percent' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Medicine $medicine) {
            if ($medicine->isDirty('name') || blank($medicine->normalized_name)) {
                $medicine->normalized_name = static::normalizeName($medicine->name);
            }
        });
    }

    public static function normalizeName(?string $name): string
    {
        $name = mb_strtolower(trim((string) $name));
        $name = preg_replace('/[^a-z0-9]+/u', ' ', $name) ?: '';

        return trim(preg_replace('/\s+/', ' ', $name) ?: '');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'medicine_category_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(MedicineStockTransaction::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(MedicinePurchaseItem::class);
    }

    public function isLowStock(): bool
    {
        return (int) $this->stock > 0 && (int) $this->stock <= (int) $this->reorder_level;
    }

    public function isOutOfStock(): bool
    {
        return (int) $this->stock <= 0;
    }
}
