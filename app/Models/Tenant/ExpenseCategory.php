<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends TenantModel
{
    protected $fillable = [
        'name', 'status',
    ];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
