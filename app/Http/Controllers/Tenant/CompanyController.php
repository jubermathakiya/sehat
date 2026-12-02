<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Company::withCount('contractors')->latest();
        if ($q = $request->get('q')) {
            $query->where('name', 'like', "%{$q}%");
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $companies = $query->paginate(20)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.companies.index',
            'tenant.companies._table',
            compact('companies')
        );
    }

    public function create(Request $request)
    {
        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.companies._form_modal', [
                    'company' => null,
                    'mode' => 'create',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.companies.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        Company::create($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Company created.');
        }

        return redirect()->route('tenant.companies.index')->with('success', 'Company created.');
    }

    public function edit(Request $request, Company $company)
    {
        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.companies._form_modal', [
                    'company' => $company,
                    'mode' => 'edit',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($request->hasFile('logo')) {
            $tenantId = session('tenant_customer_id');
            $data['logo'] = $request->file('logo')->store("tenants/{$tenantId}/logos", 'public');
        } else {
            unset($data['logo']);
        }

        $company->update($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Company updated.');
        }

        return redirect()->route('tenant.companies.index')->with('success', 'Company updated.');
    }

    public function destroy(Request $request, Company $company)
    {
        if ($company->contractors()->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete company with associated contractors.', [], 422);
            }

            return back()->with('error', 'Cannot delete company with associated contractors.');
        }

        if ($company->patients()->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete company with associated patients.', [], 422);
            }

            return back()->with('error', 'Cannot delete company with associated patients.');
        }

        $company->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Company deleted.');
        }

        return redirect()->route('tenant.companies.index')->with('success', 'Company deleted.');
    }
}
