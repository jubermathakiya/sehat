<?php

namespace App\Services\Tenant\Finance;

use App\Models\Tenant\Patient;
use App\Models\Tenant\Payment;
use App\Support\FinancialYear;
use App\Support\SehatDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MonthClearanceService
{
    /**
     * Months in the selected FY that have company/contractor patients, with clearance status.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function monthsForOrganization(
        string $sourceType,
        int $companyId,
        ?int $contractorId = null
    ): Collection {
        $fy = FinancialYear::selected();
        [$fyStart, $fyEnd] = FinancialYear::period($fy);

        $rows = [];
        $cursor = $fyStart->copy()->startOfMonth();
        while ($cursor->lte($fyEnd)) {
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd = $cursor->copy()->endOfMonth();
            if ($monthEnd->gt($fyEnd)) {
                $monthEnd = $fyEnd->copy();
            }

            $patientsQuery = $this->patientsQuery($sourceType, $companyId, $contractorId);
            $this->applyRegistrationMonth($patientsQuery, $monthStart, $monthEnd);
            $patients = $patientsQuery->get([
                'id', 'charges', 'total_paid', 'outstanding_balance', 'payment_status',
            ]);

            if ($patients->isNotEmpty()) {
                $charges = (float) $patients->sum(fn (Patient $p) => (float) ($p->charges ?? 0));
                $paid = (float) $patients->sum(fn (Patient $p) => (float) ($p->total_paid ?? 0));
                $due = (float) $patients->sum(fn (Patient $p) => (float) ($p->outstanding_balance ?? 0));
                $status = $due <= 0 ? 'cleared' : ($paid > 0 ? 'partial' : 'pending');

                $payments = Payment::query()
                    ->where('source_type', $sourceType)
                    ->where('company_id', $companyId)
                    ->when(
                        $sourceType === 'contractor',
                        fn (Builder $q) => $q->where('contractor_id', $contractorId),
                        fn (Builder $q) => $q->whereNull('contractor_id')
                    )
                    ->whereDate('coverage_month', $monthStart->toDateString())
                    ->orderByDesc('payment_date')
                    ->get(['id', 'payment_number', 'payment_date', 'amount', 'allocated_amount', 'payment_mode']);

                $rows[] = [
                    'coverage_month' => $monthStart->toDateString(),
                    'month_label' => $monthStart->format('F Y'),
                    'patients' => $patients->count(),
                    'total_charges' => round($charges, 2),
                    'total_paid' => round($paid, 2),
                    'outstanding' => round($due, 2),
                    'status' => $status,
                    'payments' => $payments,
                ];
            }

            $cursor->addMonthNoOverflow();
        }

        return collect($rows)->sortByDesc('coverage_month')->values();
    }

    /**
     * Dropdown options: months that still have outstanding (plus optional selected).
     *
     * @return list<array{value:string,label:string,outstanding:float,patients:int}>
     */
    public function outstandingMonthOptions(
        string $sourceType,
        int $companyId,
        ?int $contractorId = null
    ): array {
        return $this->monthsForOrganization($sourceType, $companyId, $contractorId)
            ->filter(fn (array $row) => (float) $row['outstanding'] > 0)
            ->map(fn (array $row) => [
                'value' => $row['coverage_month'],
                'label' => $row['month_label'].' — due ₹'.number_format((float) $row['outstanding'], 0),
                'outstanding' => (float) $row['outstanding'],
                'patients' => (int) $row['patients'],
            ])
            ->values()
            ->all();
    }

    public function normalizeCoverageMonth(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $storage = SehatDate::toStorage($value) ?? $value;

        try {
            if (preg_match('/^\d{4}-\d{2}$/', $storage)) {
                return Carbon::createFromFormat('Y-m', $storage)->startOfMonth()->toDateString();
            }

            return Carbon::parse($storage)->startOfMonth()->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public function applyRegistrationMonth(Builder $query, Carbon $start, Carbon $end): void
    {
        $query->where(function (Builder $builder) use ($start, $end) {
            $builder->whereBetween('registration_date', [$start->toDateString(), $end->toDateString()])
                ->orWhere(function (Builder $inner) use ($start, $end) {
                    $inner->whereNull('registration_date')
                        ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
                });
        });
    }

    protected function patientsQuery(string $sourceType, int $companyId, ?int $contractorId): Builder
    {
        $query = Patient::query()->where('company_id', $companyId);

        if ($sourceType === 'contractor') {
            $query->where('contractor_id', $contractorId ?: 0);
        } else {
            $query->whereNull('contractor_id');
        }

        return $query;
    }
}
