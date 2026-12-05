<?php

namespace App\Services\Tenant;

use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\Patient;
use App\Support\FinancialYear;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MonthlyPatientReportService
{
    /**
     * @return array{
     *   month: int,
     *   year: int,
     *   month_label: string,
     *   company_id: ?int,
     *   contractor_id: ?int,
     *   company: ?Company,
     *   contractor: ?Contractor,
     *   companies: Collection,
     *   contractors: Collection,
     *   patients: Collection,
     *   families: Collection,
     *   summary: array<string, float|int>
     * }
     */
    public function build(array $filters): array
    {
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $companyId = ! empty($filters['company_id']) ? (int) $filters['company_id'] : null;
        $contractorId = ! empty($filters['contractor_id']) ? (int) $filters['contractor_id'] : null;
        $search = trim((string) ($filters['q'] ?? ''));
        $payment = in_array(($filters['payment'] ?? null), ['received', 'due'], true)
            ? $filters['payment']
            : null;

        $month = max(1, min(12, $month));
        $year = max(2000, min(2100, $year));
        $financialYear = (int) ($filters['financial_year'] ?? FinancialYear::startYearForDate(Carbon::create($year, $month, 1)));

        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = (clone $start)->endOfMonth();

        $query = Patient::query()
            ->with(['company', 'contractor', 'parent', 'familyMembers'])
            ->where(function ($builder) use ($start, $end) {
                $builder->whereBetween('registration_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhere(function ($inner) use ($start, $end) {
                        $inner->whereNull('registration_date')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->orderBy('name');

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($contractorId) {
            $query->where('contractor_id', $contractorId);
        }

        if ($payment === 'received') {
            $query->where('payment_status', 'paid');
        } elseif ($payment === 'due') {
            $query->where(function ($builder) {
                $builder->whereNull('payment_status')
                    ->orWhere('payment_status', '!=', 'paid');
            });
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('patient_code', 'like', "%{$search}%");
            });
        }

        $patients = $query->get();

        $families = $this->groupFamilies($patients);
        // Cumulative outstanding through selected month (capped at today).
        $asOf = $end->copy()->greaterThan(now()) ? now()->copy()->endOfDay() : $end->copy();
        $dueTillNow = $this->dueAmountTillNow($asOf, $companyId, $contractorId);
        // Previous due = outstanding before the selected period (excludes current month).
        $previousDue = $this->dueAmountTillNow(
            $start->copy()->subDay()->endOfDay(),
            $companyId,
            $contractorId
        );
        $summary = $this->summarize($patients, $families, $dueTillNow, $previousDue);

        $companies = Company::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $contractorsQuery = Contractor::query()->where('status', 'active')->orderBy('name');
        if ($companyId) {
            $contractorsQuery->whereHas('companies', fn ($q) => $q->where('companies.id', $companyId));
        }
        $contractors = $contractorsQuery->get(['id', 'name']);

        return [
            'q' => $search !== '' ? $search : null,
            'month' => $month,
            'year' => $year,
            'financial_year' => $financialYear,
            'financial_year_label' => FinancialYear::label($financialYear),
            'month_label' => $start->format('F Y'),
            'company_id' => $companyId,
            'contractor_id' => $contractorId,
            'payment' => $payment,
            'company' => $companyId ? Company::query()->find($companyId) : null,
            'contractor' => $contractorId ? Contractor::query()->find($contractorId) : null,
            'companies' => $companies,
            'contractors' => $contractors,
            'patients' => $patients,
            'families' => $families,
            'summary' => $summary,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
        ];
    }

    /**
     * Cumulative outstanding balance for patients registered on/before $asOf (FY-scoped).
     */
    protected function dueAmountTillNow(
        Carbon $asOf,
        ?int $companyId,
        ?int $contractorId
    ): float {
        $query = Patient::query()
            ->where(function ($builder) use ($asOf) {
                $builder->whereDate('registration_date', '<=', $asOf->toDateString())
                    ->orWhere(function ($inner) use ($asOf) {
                        $inner->whereNull('registration_date')
                            ->where('created_at', '<=', $asOf->copy()->endOfDay());
                    });
            })
            ->where('outstanding_balance', '>', 0);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($contractorId) {
            $query->where('contractor_id', $contractorId);
        }

        return round((float) $query->sum('outstanding_balance'), 2);
    }

    /**
     * @param  Collection<int, Patient>  $patients
     * @return Collection<int, array<string, mixed>>
     */
    protected function groupFamilies(Collection $patients): Collection
    {
        $grouped = [];

        foreach ($patients as $patient) {
            $head = $patient->isFamilyHead() ? $patient : ($patient->parent ?: $patient);
            $key = 'family-'.$head->id;

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'head' => $head,
                    'members' => collect(),
                    'total_charges' => 0.0,
                    'total_received' => 0.0,
                    'total_pending' => 0.0,
                ];
            }

            $grouped[$key]['members']->push($patient);
            $charges = (float) ($patient->charges ?? 0);
            $grouped[$key]['total_charges'] += $charges;

            if (($patient->payment_status ?? '') === 'paid') {
                $grouped[$key]['total_received'] += $charges;
            } else {
                $grouped[$key]['total_pending'] += $charges;
            }
        }

        return collect(array_values($grouped))
            ->filter(function (array $family) {
                $head = $family['head'];

                // Family-wise report is for company + contractor families only.
                // Skip local patients and company-only (direct) patients.
                if (! $head->contractor_id) {
                    return false;
                }

                $members = $family['members'];
                $hasFamilyStructure = $members->count() > 1
                    || $members->contains(fn (Patient $member) => ! empty($member->parent_patient_id))
                    || ($head->relationLoaded('familyMembers') && $head->familyMembers->isNotEmpty());

                return $hasFamilyStructure;
            })
            ->sortBy(function (array $family) {
                return mb_strtolower((string) ($family['head']->name ?? ''));
            })
            ->values();
    }

    /**
     * @param  Collection<int, Patient>  $patients
     * @param  Collection<int, array<string, mixed>>  $families
     * @return array<string, float|int>
     */
    protected function summarize(
        Collection $patients,
        Collection $families,
        float $dueTillNow,
        float $previousDue = 0.0
    ): array {
        $totalCharges = (float) $patients->sum(fn (Patient $p) => (float) ($p->charges ?? 0));
        $totalReceived = (float) $patients
            ->filter(fn (Patient $p) => ($p->payment_status ?? '') === 'paid')
            ->sum(fn (Patient $p) => (float) ($p->charges ?? 0));
        $currentMonthPending = (float) $patients
            ->filter(fn (Patient $p) => ($p->payment_status ?? '') !== 'paid')
            ->sum(fn (Patient $p) => (float) ($p->charges ?? 0));

        return [
            'patients' => $patients->count(),
            'families' => $families->count(),
            'total_charges' => round($totalCharges, 2),
            'total_received' => round($totalReceived, 2),
            // Cumulative outstanding till now (includes selected period)
            'total_pending' => round($dueTillNow, 2),
            // Outstanding before selected period only
            'previous_due' => round($previousDue, 2),
            'current_month_pending' => round($currentMonthPending, 2),
            'paid_patients' => $patients->where('payment_status', 'paid')->count(),
            'unpaid_patients' => $patients->filter(fn (Patient $p) => ($p->payment_status ?? '') !== 'paid')->count(),
        ];
    }
}
