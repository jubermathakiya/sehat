<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = ExpenseCategory::query()->withCount('expenses')->orderBy('name');

        if ($q = $request->get('q')) {
            $query->where('name', 'like', "%{$q}%");
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $categories = $query->paginate(30)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.expense-categories.index',
            'tenant.expense-categories._table',
            compact('categories')
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:tenant.expense_categories,name'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        ExpenseCategory::create($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Category created.');
        }

        return redirect()->route('tenant.expense-categories.index')->with('success', 'Category created.');
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tenant.expense_categories', 'name')->ignore($expenseCategory->id),
            ],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $expenseCategory->update($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Category updated.');
        }

        return redirect()->route('tenant.expense-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Request $request, ExpenseCategory $expenseCategory)
    {
        if ($expenseCategory->expenses()->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete a category that has expenses.', [], 422);
            }

            return back()->with('error', 'Cannot delete a category that has expenses.');
        }

        $expenseCategory->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Category deleted.');
        }

        return redirect()->route('tenant.expense-categories.index')->with('success', 'Category deleted.');
    }
}
