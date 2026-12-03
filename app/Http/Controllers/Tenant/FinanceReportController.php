<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\Expense;
use App\Models\Tenant\Patient;
use App\Models\Tenant\PatientLedger;
use App\Models\Tenant\Payment;
use App\Support\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceReportController extends Controller
{
    use HandlesAjax;

    public function index()
    {
        return view('tenant.finance-reports.index');
    }

    public function payments(Request $request)
    {
        [$from, $to] = $this->range($request);

        $query = Payment::query()
            ->with(['patient:id,name', 'company:id,name', 'contractor:id,name'])
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->latest('payment_date')
            ->latest('id');

        if ($source = $request->get('source_type')) {
            $query->where('source_type', $source);
        }

        $rows = $query->paginate(50)->withQueryString();
        $total = (float) (clone $query)->sum('amount');

        return $this->reportResponse($request, 'payments', compact('rows', 'from', 'to', 'total'));
    }

    public function expenses(Request $request)
    {
        [$from, $to] = $this->range($request);

        $query = Expense::query()
            ->with('category:id,name')
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->latest('expense_date')
            ->latest('id');

        if ($categoryId = $request->get('expense_category_id')) {
            $query->where('expense_category_id', $categoryId);
        }

        $rows = $query->paginate(50)->withQueryString();
        $total = (float) (clone $query)->sum('amount');

        return $this->reportResponse($request, 'expenses', compact('rows', 'from', 'to', 'total'));
    }

    public function patientOutstanding(Request $request)
    {
        $query = Patient::query()
            ->with(['company:id,name', 'contractor:id,name'])
            ->where('outstanding_balance', '>', 0)
            ->orderByDesc('outstanding_balance');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('patient_code', 'like', "%{$q}%");
            });
        }

        $rows = $query->paginate(50)->withQueryString();
        $total = (float) (clone $query)->sum('outstanding_balance');

        return $this->reportResponse($request, 'patient-outstanding', compact('rows', 'total'));
    }

    public function companyOutstanding(Request $request)
    {
        $rows = Company::query()
            ->select('companies.id', 'companies.name')
            ->selectRaw('COUNT(patients.id) as patient_count')
            ->selectRaw('COALESCE(SUM(patients.outstanding_balance), 0) as outstanding')
            ->selectRaw('COALESCE(SUM(patients.charges), 0) as total_charges')
            ->selectRaw('COALESCE(SUM(patients.total_paid), 0) as total_paid')
            ->leftJoin('patients', function ($join) {
                $join->on('patients.company_id', '=', 'companies.id')
                    ->whereNull('patients.contractor_id')
                    ->where('patients.financial_year', FinancialYear::selected());
            })
            ->groupBy('companies.id', 'companies.name')
            ->havingRaw('COALESCE(SUM(patients.outstanding_balance), 0) > 0')
            ->orderByDesc('outstanding')
            ->paginate(50)
            ->withQueryString();

        $total = (float) Patient::query()
            ->whereNotNull('company_id')
            ->whereNull('contractor_id')
            ->where('outstanding_balance', '>', 0)
            ->sum('outstanding_balance');

        return $this->reportResponse($request, 'company-outstanding', compact('rows', 'total'));
    }

    public function contractorOutstanding(Request $request)
    {
        $rows = Contractor::query()
            ->select('contractors.id', 'contractors.name', 'contractors.contractor_code')
            ->selectRaw('COUNT(patients.id) as patient_count')
            ->selectRaw('COALESCE(SUM(patients.outstanding_balance), 0) as outstanding')
            ->selectRaw('COALESCE(SUM(patients.charges), 0) as total_charges')
            ->selectRaw('COALESCE(SUM(patients.total_paid), 0) as total_paid')
            ->leftJoin('patients', function ($join) {
                $join->on('patients.contractor_id', '=', 'contractors.id')
                    ->where('patients.financial_year', FinancialYear::selected());
            })
            ->groupBy('contractors.id', 'contractors.name', 'contractors.contractor_code')
            ->havingRaw('COALESCE(SUM(patients.outstanding_balance), 0) > 0')
            ->orderByDesc('outstanding')
            ->paginate(50)
            ->withQueryString();

        $total = (float) Patient::query()
            ->whereNotNull('contractor_id')
            ->where('outstanding_balance', '>', 0)
            ->sum('outstanding_balance');

        return $this->reportResponse($request, 'contractor-outstanding', compact('rows', 'total'));
    }

    public function patientLedger(Request $request)
    {
        [$from, $to] = $this->range($request);

        $query = PatientLedger::query()
            ->with('patient:id,name,patient_code')
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->latest('entry_date')
            ->latest('id');

        if ($patientId = $request->get('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($type = $request->get('entry_type')) {
            $query->where('entry_type', $type);
        }

        $rows = $query->paginate(50)->withQueryString();

        return $this->reportResponse($request, 'patient-ledger', compact('rows', 'from', 'to'));
    }

    public function incomeExpense(Request $request)
    {
        [$from, $to] = $this->range($request);

        $incomeBySource = Payment::query()
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->select('source_type', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('source_type')
            ->get();

        $expenseByCategory = Expense::query()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->leftJoin('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->select(
                DB::raw('COALESCE(expense_categories.name, "Uncategorized") as category'),
                DB::raw('SUM(expenses.amount) as total'),
                DB::raw('COUNT(expenses.id) as count')
            )
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $totalIncome = (float) $incomeBySource->sum('total');
        $totalExpense = (float) $expenseByCategory->sum('total');

        return view('tenant.finance-reports.income-expense', compact(
            'from', 'to', 'incomeBySource', 'expenseByCategory', 'totalIncome', 'totalExpense'
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function reportResponse(Request $request, string $name, array $data)
    {
        $full = "tenant.finance-reports.{$name}";
        $partial = "tenant.finance-reports._{$name}_table";

        return $this->indexResponse($request, $full, $partial, $data);
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function range(Request $request): array
    {
        [$defaultFrom, $defaultTo] = FinancialYear::defaultRangeForFilters();

        return [
            $request->get('from', $defaultFrom),
            $request->get('to', $defaultTo),
        ];
    }
}
