<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Expense;
use App\Models\Tenant\ExpenseCategory;
use App\Rules\IntegerAmount;
use App\Support\Amount;
use App\Support\CodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Expense::query()
            ->with('category:id,name')
            ->latest('expense_date')
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('expense_number', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('payee_name', 'like', "%{$q}%")
                    ->orWhere('reference_number', 'like', "%{$q}%");
            });
        }

        if ($categoryId = $request->get('expense_category_id')) {
            $query->where('expense_category_id', $categoryId);
        }

        if ($mode = $request->get('payment_mode')) {
            $query->where('payment_mode', $mode);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('expense_date', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('expense_date', '<=', $to);
        }

        $expenses = $query->paginate(20)->withQueryString();
        $categories = ExpenseCategory::query()->orderBy('name')->get(['id', 'name', 'status']);

        return $this->indexResponse(
            $request,
            'tenant.expenses.index',
            'tenant.expenses._table',
            compact('expenses', 'categories')
        );
    }

    public function create(Request $request)
    {
        $categories = ExpenseCategory::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.expenses._form_modal', [
                    'expense' => null,
                    'categories' => $categories,
                    'mode' => 'create',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['expense_number'] = CodeGenerator::expenseNumber();
        $data['created_by'] = $request->user('tenant')?->id;

        $expense = Expense::create($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Expense recorded.');
        }

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense recorded.');
    }

    public function edit(Request $request, Expense $expense)
    {
        $categories = ExpenseCategory::query()
            ->where(function ($q) use ($expense) {
                $q->where('status', 'active')
                    ->orWhere('id', $expense->expense_category_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.expenses._form_modal', [
                    'expense' => $expense,
                    'categories' => $categories,
                    'mode' => 'edit',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $this->validated($request);
        $expense->update($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Expense updated.');
        }

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Request $request, Expense $expense)
    {
        $expense->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Expense deleted.');
        }

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'expense_category_id' => ['nullable', 'integer', 'exists:tenant.expense_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', IntegerAmount::required(1)],
            'payment_mode' => ['required', Rule::in(array_keys(Expense::PAYMENT_MODES))],
            'payee_name' => ['nullable', 'string', 'max:150'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['amount'] = Amount::cast($data['amount']);

        return $data;
    }
}
