<?php

namespace App\Models\Tenant;

class ClinicSetting extends TenantModel
{
    protected $fillable = [
        'financial_year',
    ];

    protected function casts(): array
    {
        return [
            'financial_year' => 'integer',
        ];
    }
}