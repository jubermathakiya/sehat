<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Support\CodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContractorController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Contractor::with('companies')->latest();

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('contractor_code', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        if ($companyId = $request->get('company_id')) {
            $query->whereHas('companies', fn ($q) => $q->where('companies.id', $companyId));
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $contractors = $query->paginate(20)->withQueryString();
        $companies = Company::where('status', 'active')->orderBy('name')->get();

        return $this->indexResponse(
            $request,
            'tenant.contractors.index',
            'tenant.contractors._table',
            compact('contractors', 'companies')
        );
    }

    public function create(Request $request)
    {
        $companies = Company::where('status', 'active')->orderBy('name')->get();

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.contractors._form_modal', [
                    'contractor' => null,
                    'companies' => $companies,
                    'mode' => 'create',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.contractors.create', compact('companies'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'mobile' => ['required', 'string', 'max:20'],
            'alternate_mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:255'],
            'companies' => ['required', 'array', 'min:1'],
            'companies.*' => ['exists:tenant.companies,id'],
        ]);

        $contractor = Contractor::create([
            ...collect($data)->except('companies')->all(),
            'contractor_code' => CodeGenerator::uniqueFourDigit(Contractor::class),
        ]);

        $contractor->companies()->sync($data['companies']);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Contractor created.');
        }

        return redirect()->route('tenant.contractors.index')->with('success', 'Contractor created.');
    }

    public function edit(Request $request, Contractor $contractor)
    {
        $companies = Company::where('status', 'active')->orderBy('name')->get();
        $contractor->load('companies');

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.contractors._form_modal', [
                    'contractor' => $contractor,
                    'companies' => $companies,
                    'mode' => 'edit',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.contractors.edit', compact('contractor', 'companies'));
    }

    public function update(Request $request, Contractor $contractor)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'mobile' => ['required', 'string', 'max:20'],
            'alternate_mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:255'],
            'companies' => ['required', 'array', 'min:1'],
            'companies.*' => ['exists:tenant.companies,id'],
        ]);

        $contractor->update(collect($data)->except('companies')->all());
        $contractor->companies()->sync($data['companies']);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Contractor updated.');
        }

        return redirect()->route('tenant.contractors.index')->with('success', 'Contractor updated.');
    }

    public function destroy(Request $request, Contractor $contractor)
    {
        if ($contractor->patients()->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete contractor with associated patients.', [], 422);
            }

            return back()->with('error', 'Cannot delete contractor with associated patients.');
        }

        $contractor->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Contractor deleted.');
        }

        return redirect()->route('tenant.contractors.index')->with('success', 'Contractor deleted.');
    }
}
