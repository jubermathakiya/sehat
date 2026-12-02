<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineSupplier extends TenantModel
{
    protected $fillable = [
        'name', 'contact_person', 'mobile', 'email', 'address',
        'gst_number', 'drug_license_number', 'opening_balance',
        'total_purchases', 'total_payments', 'outstanding_balance', 'status',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'total_purchases' => 'decimal:2',
            'total_payments' => 'decimal:2',
            'outstanding_balance' => 'decimal:2',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(MedicinePurchase::class, 'supplier_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MedicineSupplierPayment::class, 'supplier_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(MedicineSupplierLedger::class, 'supplier_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(MedicinePurchaseReturn::class, 'supplier_id');
    }
}
