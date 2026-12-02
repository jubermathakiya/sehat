<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicinePurchase extends TenantModel
{
    use BelongsToFinancialYear;
    protected $fillable = [
        'supplier_id', 'invoice_number', 'invoice_date', 'invoice_type', 'customer_name',
        'subtotal', 'total_discount', 'gst_amount', 'cgst', 'sgst', 'round_off', 'grand_total',
        'paid_amount', 'outstanding_amount', 'payment_status', 'payment_terms', 'status',
        'document_path', 'document_original_name', 'document_mime', 'extracted_data',
        'extraction_meta', 'notes', 'totals_mismatch', 'created_by', 'confirmed_by', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'subtotal' => 'decimal:2',
            'total_discount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'cgst' => 'decimal:2',
            'sgst' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'extracted_data' => 'array',
            'extraction_meta' => 'array',
            'totals_mismatch' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MedicineSupplier::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicinePurchaseItem::class, 'medicine_purchase_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MedicineSupplierPayment::class, 'medicine_purchase_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function refreshPaymentStatus(): void
    {
        $paid = (float) $this->paid_amount;
        $total = (float) $this->grand_total;
        $outstanding = max(0, round($total - $paid, 2));

        $status = 'unpaid';
        if ($paid <= 0) {
            $status = 'unpaid';
        } elseif ($outstanding <= 0.009) {
            $status = 'paid';
            $outstanding = 0;
        } else {
            $status = 'partial';
        }

        $this->forceFill([
            'outstanding_amount' => $outstanding,
            'payment_status' => $status,
        ])->save();
    }
}
