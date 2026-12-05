<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\MedicalHistory;
use App\Models\Tenant\Patient;
use App\Rules\IntegerAmount;
use App\Services\Tenant\Finance\PatientAccountService;
use App\Services\Tenant\Finance\PaymentService;
use App\Support\CodeGenerator;
use App\Support\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Patient::with(['company', 'contractor', 'parent'])->latest();

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        if ($companyId = $request->get('company_id')) {
            $query->where('company_id', $companyId);
        }

        if ($contractorId = $request->get('contractor_id')) {
            $query->where('contractor_id', $contractorId);
        }

        if ($request->get('patient_type') === 'parent') {
            $query->whereNull('parent_patient_id');
        } elseif ($request->get('patient_type') === 'member') {
            $query->whereNotNull('parent_patient_id');
        }

        if ($request->get('registration_mode') === 'direct') {
            $query->whereNotNull('company_id')->whereNull('contractor_id');
        } elseif ($request->get('registration_mode') === 'contractor') {
            $query->whereNotNull('contractor_id');
        } elseif ($request->get('registration_mode') === 'local') {
            $query->whereNull('company_id')->whereNull('contractor_id');
        }

        if (in_array($request->get('payment_status'), ['paid', 'unpaid'], true)) {
            $query->where('payment_status', $request->get('payment_status'));
        }

        if (in_array($request->get('payment_type'), ['cash', 'online'], true)) {
            $query->where('payment_type', $request->get('payment_type'));
        }

        $patients = $query->paginate(20)->withQueryString();
        $companies = Company::where('status', 'active')->orderBy('name')->get();
        $contractors = Contractor::where('status', 'active')->orderBy('name')->get();
        $formContractors = collect();
        $parents = collect();

        return $this->indexResponse(
            $request,
            'tenant.patients.index',
            'tenant.patients._table',
            compact('patients', 'companies', 'contractors', 'formContractors', 'parents')
        );
    }

    public function create(Request $request)
    {
        $payload = $this->formPayload($request);

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.patients._form_modal', array_merge($payload, [
                    'patient' => null,
                    'mode' => 'create',
                ]))
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.patients.create', $payload);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data = $this->normalizeFamilyAndAge($data);
        $data['patient_code'] = CodeGenerator::patientCode();
        $data['registration_date'] = $data['registration_date'] ?? now()->toDateString();
        $data['status'] = 'active';

        $wantedPaid = ($data['payment_status'] ?? '') === 'paid';
        $paymentType = $data['payment_type'] ?? null;

        $patient = Patient::create($data);

        app(PatientAccountService::class)->syncCharge(
            $patient,
            $request->user('tenant')?->id,
            $patient->registration_date?->toDateString()
        );

        $patient->refresh();

        if ($wantedPaid && (float) $patient->outstanding_balance > 0) {
            $mode = ($paymentType === 'cash') ? 'cash' : 'online';
            app(PaymentService::class)->recordPatientPayment(
                $patient,
                (float) $patient->outstanding_balance,
                $patient->registration_date?->toDateString() ?? now()->toDateString(),
                $mode,
                $request->user('tenant')?->id,
                null,
                'Recorded with patient registration'
            );
            $patient->refresh();
            if ($paymentType) {
                $patient->forceFill(['payment_type' => $paymentType])->save();
            }
        }

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Patient registered.', [
                'patient_id' => $patient->id,
            ]);
        }

        return redirect()->route('tenant.patients.show', $patient)->with('success', 'Patient registered.');
    }

    public function show(Patient $patient)
    {
        $patient->load([
            'company',
            'contractor.companies',
            'familyMembers.contractor',
            'parent.company',
            'prescriptions',
            'medicalHistories.documents',
            'documents',
            'ledgerEntries' => fn ($q) => $q->limit(10),
        ]);

        $familyRoot = $patient->isFamilyHead() ? $patient : $patient->parent;
        if ($familyRoot) {
            $familyRoot->load(['familyMembers' => fn ($q) => $q->orderBy('name')]);
        }

        return view('tenant.patients.show', compact('patient', 'familyRoot'));
    }

    public function edit(Request $request, Patient $patient)
    {
        $payload = $this->formPayload($request, $patient);

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.patients._form_modal', array_merge($payload, [
                    'patient' => $patient,
                    'mode' => 'edit',
                ]))
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.patients.edit', array_merge($payload, compact('patient')));
    }

    public function update(Request $request, Patient $patient)
    {
        $data = $this->validated($request, $patient);
        $data = $this->normalizeFamilyAndAge($data, $patient);

        $wantedPaid = ($data['payment_status'] ?? '') === 'paid';
        $paymentType = $data['payment_type'] ?? null;

        $patient->update($data);

        app(PatientAccountService::class)->syncCharge(
            $patient,
            $request->user('tenant')?->id,
            now()->toDateString()
        );

        $patient->refresh();

        if ($wantedPaid && (float) $patient->outstanding_balance > 0) {
            $mode = ($paymentType === 'cash') ? 'cash' : 'online';
            app(PaymentService::class)->recordPatientPayment(
                $patient,
                (float) $patient->outstanding_balance,
                now()->toDateString(),
                $mode,
                $request->user('tenant')?->id,
                null,
                'Recorded with patient update'
            );
            $patient->refresh();
            if ($paymentType) {
                $patient->forceFill(['payment_type' => $paymentType])->save();
            }
        }

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Patient updated.');
        }

        return redirect()->route('tenant.patients.show', $patient)->with('success', 'Patient updated.');
    }

    public function destroy(Request $request, Patient $patient)
    {
        if ($patient->familyMembers()->withoutGlobalScope('financial_year')->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete a family head who still has family members.', [], 422);
            }

            return back()->with('error', 'Cannot delete a family head who still has family members.');
        }

        $patient->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Patient deleted.');
        }

        return redirect()->route('tenant.patients.index')->with('success', 'Patient deleted.');
    }

    public function contractorsByCompany(Request $request)
    {
        $request->validate([
            'company_id' => ['required', 'exists:tenant.companies,id'],
        ]);

        $contractors = Contractor::query()
            ->where('status', 'active')
            ->whereHas('companies', fn ($q) => $q->where('companies.id', $request->company_id))
            ->orderBy('name')
            ->get(['id', 'name', 'contractor_code']);

        return response()->json(['data' => $contractors]);
    }

    public function searchParents(Request $request)
    {
        $request->validate([
            'company_id' => ['required', 'exists:tenant.companies,id'],
            'contractor_id' => ['nullable', 'exists:tenant.contractors,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        $query = Patient::query()
            ->where('company_id', $request->company_id)
            ->whereNull('parent_patient_id')
            ->where('status', 'active')
            ->orderBy('name')
            ->limit(30);

        if ($request->filled('contractor_id')) {
            $query->where('contractor_id', $request->contractor_id);
        } else {
            $query->whereNotNull('contractor_id');
        }

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        if ($exclude = $request->get('exclude_id')) {
            $query->where('id', '!=', $exclude);
        }

        return response()->json([
            'data' => $query->get(['id', 'name', 'mobile', 'contractor_id']),
        ]);
    }

    public function searchPatients(Request $request)
    {
        $data = $request->validate([
            'registration_mode' => ['required', Rule::in(['direct', 'contractor'])],
            'company_id' => ['required', 'exists:tenant.companies,id'],
            'contractor_id' => [
                Rule::requiredIf($request->input('registration_mode') === 'contractor'),
                'nullable',
                'exists:tenant.contractors,id',
            ],
            'q' => ['nullable', 'string', 'max:100'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        $query = Patient::query()
            ->where('company_id', $data['company_id'])
            ->where('status', 'active')
            ->orderBy('name')
            ->limit(30);

        if ($data['registration_mode'] === 'direct') {
            $query->whereNull('contractor_id');
        } else {
            $query->where('contractor_id', $data['contractor_id']);
        }

        if (! empty($data['q'])) {
            $q = $data['q'];
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        if (! empty($data['exclude_id'])) {
            $query->where('id', '!=', $data['exclude_id']);
        }

        $rows = $query->get([
            'id', 'name', 'mobile', 'gender', 'address', 'notes', 'charges',
            'payment_status', 'payment_type', 'company_id', 'contractor_id',
            'parent_patient_id', 'family_relation',
        ]);

        // One suggestion per name within this hierarchy (case-insensitive).
        $seenNames = [];
        $uniqueRows = $rows->filter(function (Patient $patient) use (&$seenNames) {
            $key = mb_strtolower(trim((string) $patient->name));
            if ($key === '' || isset($seenNames[$key])) {
                return false;
            }
            $seenNames[$key] = true;

            return true;
        })->values();

        return response()->json([
            'results' => $uniqueRows->map(function (Patient $patient) {
                return [
                    'id' => $patient->id,
                    'text' => $patient->name,
                    'name' => $patient->name,
                    'existing' => true,
                ];
            })->values(),
        ]);
    }

    public function storeVisit(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'visit_date' => ['required', 'date'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'treatment_details' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'document' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
            'document_title' => ['nullable', 'string', 'max:255'],
        ]);

        $history = MedicalHistory::create([
            'patient_id' => $patient->id,
            'visit_date' => $data['visit_date'],
            'diagnosis' => $data['diagnosis'] ?? null,
            'treatment_details' => $data['treatment_details'] ?? null,
            'allergies' => $data['allergies'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($request->hasFile('document')) {
            $tenantId = session('tenant_customer_id');
            $path = $request->file('document')->store("tenants/{$tenantId}/documents", 'public');
            $history->documents()->create([
                'patient_id' => $patient->id,
                'title' => $data['document_title'] ?? 'Medical Report',
                'file_path' => $path,
                'file_type' => $request->file('document')->getClientMimeType(),
            ]);
        }

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Visit / medical record saved.');
        }

        return redirect()
            ->route('tenant.patients.show', $patient)
            ->with('success', 'Visit / medical record saved.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(Request $request, ?Patient $patient = null): array
    {
        $companies = Company::where('status', 'active')->orderBy('name')->get();
        $companyId = old(
            'company_id',
            $patient?->company_id
                ?? $request->get('company_id')
                ?? optional(Patient::find($request->get('parent_id')))->company_id
        );

        $contractors = collect();
        if ($companyId) {
            $contractors = Contractor::query()
                ->where('status', 'active')
                ->whereHas('companies', fn ($q) => $q->where('companies.id', $companyId))
                ->orderBy('name')
                ->get();
        }

        $parent = null;
        $parentId = old('parent_patient_id', $patient?->parent_patient_id ?? $request->get('parent_id'));
        if ($parentId) {
            $parent = Patient::with('company', 'contractor')->find($parentId);
        }

        $parents = collect();
        if ($companyId) {
            $parents = Patient::query()
                ->where('company_id', $companyId)
                ->whereNull('parent_patient_id')
                ->when($patient, fn ($q) => $q->where('id', '!=', $patient->id))
                ->where('status', 'active')
                ->orderBy('name')
                ->limit(100)
                ->get();
        }

        return compact('companies', 'contractors', 'parent', 'parents');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Patient $patient = null): array
    {
        $registrationMode = $request->input(
            'registration_mode',
            $patient?->registrationMode() ?? 'local'
        );
        $isLocal = $registrationMode === 'local';
        $isCompany = $registrationMode === 'direct';
        $isContractor = $registrationMode === 'contractor';
        $patientType = ($isLocal || $isCompany)
            ? 'parent'
            : $request->input('patient_type', $patient?->parent_patient_id ? 'member' : 'parent');
        $mobileRequired = $isContractor && $patientType === 'parent';
        [$fyStart, $fyEnd] = FinancialYear::period(FinancialYear::selected());
        $registrationMax = now()->lt($fyEnd) ? now()->toDateString() : $fyEnd->toDateString();
        if (now()->lt($fyStart)) {
            $registrationMax = $fyStart->toDateString();
        }

        $data = $request->validate([
            'registration_mode' => ['required', Rule::in(['direct', 'contractor', 'local'])],
            'company_id' => [
                Rule::requiredIf(! $isLocal),
                'nullable',
                'exists:tenant.companies,id',
            ],
            'contractor_id' => [
                Rule::requiredIf($isContractor),
                'nullable',
                'exists:tenant.contractors,id',
            ],
            'name' => ['required', 'string', 'max:50'],
            'registration_date' => [
                'required',
                'date',
                'after_or_equal:'.$fyStart->toDateString(),
                'before_or_equal:'.$registrationMax,
            ],
            'mobile' => [
                Rule::requiredIf($mobileRequired),
                'nullable',
                'regex:/^[0-9]{1,10}$/',
            ],
            'gender' => ['nullable', Rule::in(['male', 'female', 'child'])],
            'address' => ['nullable', 'string', 'max:255'],
            'patient_type' => [
                Rule::requiredIf($isContractor),
                'nullable',
                Rule::in(['parent', 'member']),
            ],
            'parent_patient_id' => [
                Rule::requiredIf($isContractor && $patientType === 'member'),
                'nullable',
                Rule::exists('tenant.patients', 'id')->where('financial_year', FinancialYear::selected()),
            ],
            'family_relation' => [
                'nullable',
                Rule::in(array_keys(Patient::RELATIONS)),
            ],
            'charges' => ['required', IntegerAmount::required(0, 99999)],
            'payment_status' => ['required', Rule::in(array_keys(Patient::PAYMENT_STATUSES))],
            'payment_type' => [
                'required_if:payment_status,paid',
                'nullable',
                Rule::in(array_keys(Patient::PAYMENT_TYPES)),
            ],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'mobile.required' => 'Mobile is required for Parent / Head of Family.',
            'mobile.regex' => 'Mobile must contain digits only (maximum 10 digits).',
            'name.max' => 'Patient name may not be greater than 50 characters.',
            'registration_date.required' => 'Date is required.',
            'registration_date.date' => 'Date must be a valid date.',
            'registration_date.after_or_equal' => 'Date must fall within the selected financial year.',
            'registration_date.before_or_equal' => 'Date cannot be a future date.',
            'charges.required' => 'Charges is required.',
            'charges.integer' => 'Charges must be a whole number.',
            'charges.min' => 'Charges cannot be negative.',
            'charges.max' => 'Charges may not be greater than 5 digits.',
            'payment_status.required' => 'Payment status is required.',
            'payment_status.in' => 'Payment status must be Paid or Unpaid.',
            'payment_type.required_if' => 'Payment type is required when payment status is Paid.',
            'payment_type.in' => 'Payment type must be Cash or Online.',
            'patient_type.required' => 'Patient type is required for Company + Contractor patients.',
            'parent_patient_id.required' => 'Parent patient is required for Family Member.',
            'company_id.required' => 'Company is required for this registration type.',
            'contractor_id.required' => 'Contractor is required for Company + Contractor patients.',
        ]);

        if (empty($data['payment_status'])) {
            $data['payment_status'] = Patient::defaultPaymentStatusForMode($registrationMode);
        }

        if (($data['payment_status'] ?? '') !== 'paid') {
            $data['payment_type'] = $data['payment_type'] ?: null;
        }

        if ($isLocal) {
            $data['company_id'] = null;
            $data['contractor_id'] = null;
            $data['patient_type'] = 'parent';
            $data['parent_patient_id'] = null;
            $data['family_relation'] = null;
        } elseif ($isCompany) {
            $data['contractor_id'] = null;
            $data['patient_type'] = 'parent';
            $data['parent_patient_id'] = null;
            $data['family_relation'] = null;
            $data['address'] = null;
        } else {
            // Company + Contractor: address not used; mobile only for head of family.
            $data['address'] = null;
            if ($patientType === 'member') {
                $data['mobile'] = null;
            }
            if ($patientType === 'parent') {
                $data['parent_patient_id'] = null;
                $data['family_relation'] = null;
            }
        }

        if (! $isLocal) {
            $this->assertCompanyContractorRules($data, $patient);
        }

        unset($data['registration_mode']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeFamilyAndAge(array $data, ?Patient $patient = null): array
    {
        if (($data['patient_type'] ?? 'parent') === 'parent') {
            $data['parent_patient_id'] = null;
            $data['family_relation'] = null;
        }

        unset($data['patient_type']);

        if (empty($data['contractor_id'])) {
            $data['contractor_id'] = null;
        }

        if (array_key_exists('mobile', $data) && $data['mobile'] === '') {
            $data['mobile'] = null;
        }

        $data['charges'] = (int) ($data['charges'] ?? 0);

        if (Patient::wouldCreateCycle($patient?->id, $data['parent_patient_id'] ?? null)) {
            throw ValidationException::withMessages([
                'parent_patient_id' => 'Invalid parent selection — this would create a circular family relationship.',
            ]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function assertCompanyContractorRules(array $data, ?Patient $patient = null): void
    {
        $companyId = (int) ($data['company_id'] ?? 0);
        $contractorId = ! empty($data['contractor_id']) ? (int) $data['contractor_id'] : null;

        if (! $companyId) {
            throw ValidationException::withMessages([
                'company_id' => 'Company is required for this registration type.',
            ]);
        }

        if ($contractorId) {
            $belongs = Contractor::query()
                ->where('id', $contractorId)
                ->whereHas('companies', fn ($q) => $q->where('companies.id', $companyId))
                ->exists();

            if (! $belongs) {
                throw ValidationException::withMessages([
                    'contractor_id' => 'The selected contractor does not belong to the selected company.',
                ]);
            }
        }

        if (($data['patient_type'] ?? 'parent') === 'member') {
            $parent = Patient::find($data['parent_patient_id'] ?? null);

            if (! $parent) {
                throw ValidationException::withMessages([
                    'parent_patient_id' => 'Please select a valid parent / head of family.',
                ]);
            }

            if (! $parent->isFamilyHead()) {
                throw ValidationException::withMessages([
                    'parent_patient_id' => 'Family members must be linked to a head of family, not another family member.',
                ]);
            }

            if ((int) $parent->company_id !== $companyId) {
                throw ValidationException::withMessages([
                    'company_id' => 'Parent and family members must belong to the same company.',
                ]);
            }

            if ($contractorId && (int) ($parent->contractor_id ?? 0) !== $contractorId) {
                throw ValidationException::withMessages([
                    'parent_patient_id' => 'Parent and family members must belong to the same contractor.',
                ]);
            }
        }
    }

}
