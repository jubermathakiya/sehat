<?php

namespace App\Services\Tenant\Finance;

use App\Models\Tenant\Expense;
use App\Models\Tenant\Patient;
use App\Models\Tenant\Payment;
use App\Support\FinancialYear;
use App\Support\SehatDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FinanceDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(?string $from = null, ?string $to = null): array
    {
        [$from, $to] = $this->resolveRange($from, $to);

        $paymentsQuery = Payment::query()
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to);

        $expensesQuery = Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to);

        $totalIncome = (float) (clone $paymentsQuery)->sum('amount');
        $totalExpenses = (float) (clone $expensesQuery)->sum('amount');
        $allocatedIncome = (float) (clone $paymentsQuery)->sum('allocated_amount');

        $incomeBySource = (clone $paymentsQuery)
            ->select('source_type', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('source_type')
            ->pluck('total', 'source_type')
            ->map(fn ($v) => (float) $v)
            ->all();

        $expenseByCategory = Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->leftJoin('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->select(
                DB::raw('COALESCE(expense_categories.name, "Uncategorized") as category'),
                DB::raw('SUM(expenses.amount) as total')
            )
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $outstandingBase = $this->patientsInRangeQuery($from, $to)
            ->where('outstanding_balance', '>', 0);

        $patientOutstanding = (float) (clone $outstandingBase)->sum('outstanding_balance');

        $companyOutstanding = (float) (clone $outstandingBase)
            ->whereNotNull('company_id')
            ->whereNull('contractor_id')
            ->sum('outstanding_balance');

        $contractorOutstanding = (float) (clone $outstandingBase)
            ->whereNotNull('contractor_id')
            ->sum('outstanding_balance');

        $localOutstanding = (float) (clone $outstandingBase)
            ->whereNull('company_id')
            ->whereNull('contractor_id')
            ->sum('outstanding_balance');

        $recentPayments = (clone $paymentsQuery)
            ->with(['patient:id,name', 'company:id,name', 'contractor:id,name'])
            ->latest('payment_date')
            ->latest('id')
            ->limit(8)
            ->get();

        $recentExpenses = (clone $expensesQuery)
            ->with('category:id,name')
            ->latest('expense_date')
            ->latest('id')
            ->limit(8)
            ->get();

        return [
            'from' => $from,
            'to' => $to,
            'total_income' => $totalIncome,
            'total_expenses' => $totalExpenses,
            'net_balance' => round($totalIncome - $totalExpenses, 2),
            'allocated_income' => $allocatedIncome,
            'income_by_source' => $incomeBySource,
            'expense_by_category' => $expenseByCategory,
            'patient_outstanding' => $patientOutstanding,
            'company_outstanding' => $companyOutstanding,
            'contractor_outstanding' => $contractorOutstanding,
            'local_outstanding' => $localOutstanding,
            'payment_count' => (clone $paymentsQuery)->count(),
            'expense_count' => (clone $expensesQuery)->count(),
            'recent_payments' => $recentPayments,
            'recent_expenses' => $recentExpenses,
        ];
    }

    /**
     * Patients registered within the selected range (FY-scoped via model global scope).
     */
    protected function patientsInRangeQuery(string $from, string $to): Builder
    {
        return Patient::query()
            ->where(function (Builder $builder) use ($from, $to) {
                $builder->whereBetween('registration_date', [$from, $to])
                    ->orWhere(function (Builder $inner) use ($from, $to) {
                        $inner->whereNull('registration_date')
                            ->whereDate('created_at', '>=', $from)
                            ->whereDate('created_at', '<=', $to);
                    });
            });
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function resolveRange(?string $from, ?string $to): array
    {
        [$defaultFrom, $defaultTo] = FinancialYear::defaultRangeForFilters();

        $from = SehatDate::toStorage($from) ?: $defaultFrom;
        $to = SehatDate::toStorage($to) ?: $defaultTo;

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }
}
