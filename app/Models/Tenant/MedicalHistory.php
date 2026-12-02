<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalHistory extends TenantModel
{
    use BelongsToFinancialYear;
    protected $fillable = [
        'patient_id', 'visit_date', 'diagnosis',
        'treatment_details', 'allergies', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class);
    }
}
