<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends TenantModel
{
    protected $fillable = ['name', 'address', 'logo', 'remark', 'status'];

    public function contractors(): BelongsToMany
    {
        return $this->belongsToMany(Contractor::class);
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }
}
