<?php

namespace App\Models\Concerns;

use App\Support\FinancialYear;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToFinancialYear
{
    public static function bootBelongsToFinancialYear(): void
    {
        static::addGlobalScope('financial_year', function (Builder $builder) {
            $model = $builder->getModel();
            $builder->where(
                $model->getTable().'.financial_year',
                FinancialYear::selected()
            );
        });

        static::creating(function ($model) {
            if (empty($model->financial_year)) {
                $model->financial_year = FinancialYear::selected();
            }
        });
    }

    public function scopeAllFinancialYears(Builder $builder): Builder
    {
        return $builder->withoutGlobalScope('financial_year');
    }
}