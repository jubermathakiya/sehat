<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\Patient;
use App\Models\Tenant\Payment;
use App\Rules\IntegerAmount;
use App\Services\Tenant\Finance\MonthClearanceService;
use App\Services\Tenant\Finance\PaymentService;
use App\Support\Amount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Payment::query()
            ->with(['patient:id,name', 'company:id,name', 'contractor:id,name'])
            ->latest('payment_date')
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('payment_number', 'like', "%{$q}%")
                    ->orWhere('payer_name', 'like', "%{$q}%")
                    ->orWhere('reference_number', 'like', "%{$q}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('contractor', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            });
        }

        if ($source = $request->get('source_type')) {
            $query->where('source_type', $source);
        }

        if ($mode = $request->get('payment_mode')) {
            $query->where('payment_mode', $mode);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('payment_date', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('payment_date', '<=', $to);
        }

        $payments = $query->paginate(20)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.payments.index',
            'tenant.payments._table',
            compact('payments')
        );
    }

    public function create(Request $request)
    {
        return view('tenant.payments.create', $this->formOptions($request));
    }

    public function store(Request $request, PaymentService $payments)
    {
        $data = $this->validated($request);
        $payment = $payments->record($data, $request->user('tenant')?->id);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Payment recorded.', [
                'payment_id' => $payment->id,
                'redirect' => route('tenant.payments.show', $payment),
            ]);
        }

        return redirect()
            ->route('tenant.payments.show', $payment)
            ->with('success', 'Payment recorded.');
    }

    public function show(Payment $payment)
    {
        $payment->load([
            'patient',
            'company',
            'contractor',
            'allocations.patient',
            'creator:id,first_name,last_name',
        ]);

        return view('tenant.payments.show', compact('payment'));
    }

    public function outstandingPatients(Request $request, MonthClearanceService $months)
    {
        $data = $request->validate([
            'source_type' => ['required', Rule::in(['patient', 'company', 'contractor'])],
            'payment_method' => ['nullable', Rule::in(['individual', 'bulk', 'month_wise'])],
            'patient_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'contractor_id' => ['nullable', 'integer'],
            'coverage_month' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $method = $data['payment_method'] ?? 'bulk';
        $source = $data['source_type'];
        $isBulkOrg = in_array($source, ['company', 'contractor'], true)
            && in_array($method, ['bulk', 'month_wise'], true);
        $coverageMonth = $method === 'month_wise'
            ? $months->normalizeCoverageMonth($data['coverage_month'] ?? null)
            : null;

        $query = Patient::query()
            ->where('outstanding_balance', '>', 0)
            ->orderBy('name');

        // Single known patient (auto-allocate / detail load)
        if (! empty($data['patient_id']) && ($source === 'patient' || $method === 'individual')) {
            $query->where('id', $data['patient_id']);
        } elseif ($source === 'company') {
            $query->where('company_id', $data['company_id'] ?? 0)
                ->whereNull('contractor_id');
        } elseif ($source === 'contractor') {
            if (! empty($data['company_id'])) {
                $query->where('company_id', $data['company_id']);
            }
            $query->where('contractor_id', $data['contractor_id'] ?? 0);
        }

        if ($method === 'month_wise' && $coverageMonth) {
            $start = Carbon::parse($coverageMonth)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $months->applyRegistrationMonth($query, $start, $end);
        }

        if (! empty($data['q'])) {
            $q = $data['q'];
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('patient_code', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        $totalOutstanding = round((float) (clone $query)->sum('outstanding_balance'), 2);

        // Bulk company/contractor needs the full list for totals; search stays capped.
        if (! $isBulkOrg) {
            $query->limit(50);
        } else {
            $query->limit(500);
        }

        return response()->json([
            'data' => $query->get([
                'id', 'name', 'patient_code', 'mobile', 'address', 'charges',
                'total_paid', 'outstanding_balance', 'company_id', 'contractor_id',
                'registration_date',
            ]),
            'total_outstanding' => $totalOutstanding,
            'coverage_month' => $coverageMonth,
        ]);
    }

    public function monthOptions(Request $request, MonthClearanceService $months)
    {
        $data = $request->validate([
            'source_type' => ['required', Rule::in(['company', 'contractor'])],
            'company_id' => ['required', 'integer', 'exists:tenant.companies,id'],
            'contractor_id' => [
                Rule::requiredIf($request->input('source_type') === 'contractor'),
                'nullable',
                'integer',
                'exists:tenant.contractors,id',
            ],
        ]);

        return response()->json([
            'data' => $months->outstandingMonthOptions(
                $data['source_type'],
                (int) $data['company_id'],
                ! empty($data['contractor_id']) ? (int) $data['contractor_id'] : null
            ),
        ]);
    }

    public function monthClearance(Request $request, MonthClearanceService $months)
    {
        $companies = Company::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $sourceType = $request->get('source_type', 'company');
        if (! in_array($sourceType, ['company', 'contractor'], true)) {
            $sourceType = 'company';
        }
        $companyId = (int) $request->get('company_id', 0);
        $contractorId = $request->filled('contractor_id') ? (int) $request->get('contractor_id') : null;

        $contractors = collect();
        if ($companyId) {
            $contractors = Contractor::query()
                ->where('status', 'active')
                ->whereHas('companies', fn ($q) => $q->where('companies.id', $companyId))
                ->orderBy('name')
                ->get(['id', 'name', 'contractor_code']);
        }

        $rows = collect();
        if ($companyId && ($sourceType === 'company' || $contractorId)) {
            $rows = $months->monthsForOrganization($sourceType, $companyId, $contractorId);
        }

        return view('tenant.payments.month-clearance', [
            'companies' => $companies,
            'contractors' => $contractors,
            'source_type' => $sourceType,
            'company_id' => $companyId ?: null,
            'contractor_id' => $contractorId,
            'rows' => $rows,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(Request $request): array
    {
        return [
            'companies' => Company::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'contractors' => Contractor::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'contractor_code']),
            'prefill' => [
                'source_type' => $request->get('source_type', 'patient'),
                'payment_method' => $request->get('payment_method', 'bulk'),
                'patient_id' => $request->get('patient_id'),
                'company_id' => $request->get('company_id'),
                'contractor_id' => $request->get('contractor_id'),
                'coverage_month' => $request->get('coverage_month'),
            ],
            'prefillPatient' => $request->filled('patient_id')
                ? Patient::query()->find($request->get('patient_id'))
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request): array
    {
        $source = $request->input('source_type');
        $method = $request->input('payment_method', 'bulk');
        $isOrgSource = in_array($source, ['company', 'contractor'], true);
        $isIndividual = $source === 'patient'
            || ($isOrgSource && $method === 'individual');
        $isBulk = $isOrgSource && in_array($method, ['bulk', 'month_wise'], true);
        $isMonthWise = $isOrgSource && $method === 'month_wise';

        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'source_type' => ['required', Rule::in(array_keys(Payment::SOURCE_TYPES))],
            'payment_method' => [
                Rule::requiredIf($isOrgSource),
                'nullable',
                Rule::in(['individual', 'bulk', 'month_wise']),
            ],
            'patient_id' => [
                Rule::requiredIf($isIndividual),
                'nullable',
                'integer',
                'exists:tenant.patients,id',
            ],
            'company_id' => [
                Rule::requiredIf($isOrgSource),
                'nullable',
                'integer',
                'exists:tenant.companies,id',
            ],
            'contractor_id' => [
                Rule::requiredIf($source === 'contractor'),
                'nullable',
                'integer',
                'exists:tenant.contractors,id',
            ],
            'payer_name' => [
                Rule::requiredIf($source === 'other'),
                'nullable',
                'string',
                'max:150',
            ],
            'amount' => ['required', IntegerAmount::required(1)],
            'payment_mode' => ['required', Rule::in(array_keys(Payment::PAYMENT_MODES))],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coverage_month' => [
                Rule::requiredIf($isMonthWise),
                'nullable',
                'string',
                'max:20',
            ],
            'allocations' => [
                Rule::requiredIf($isBulk),
                'nullable',
                'array',
            ],
            'allocations.*.patient_id' => ['required_with:allocations', 'integer', 'exists:tenant.patients,id'],
            // 0 / empty allowed for unrecovered patients; PaymentService drops non-positive rows.
            'allocations.*.amount' => ['nullable', IntegerAmount::optional(0)],
            'allocations.*.notes' => ['nullable', 'string', 'max:255'],
        ], [
            'payer_name.required_if' => 'Payer name is required for other payments.',
            'patient_id.required' => 'Select a patient.',
            'company_id.required' => 'Select a company.',
            'contractor_id.required' => 'Select a contractor.',
            'coverage_month.required' => 'Select the month this payment clears.',
            'allocations.required' => 'Allocate this consolidated payment to at least one patient.',
            'payment_method.required' => 'Choose individual, consolidated, or month-wise payment.',
        ]);

        $months = app(MonthClearanceService::class);
        $data['coverage_month'] = $isMonthWise
            ? $months->normalizeCoverageMonth($data['coverage_month'] ?? null)
            : null;

        if ($isMonthWise && ! $data['coverage_month']) {
            throw ValidationException::withMessages([
                'coverage_month' => 'Select the month this payment clears.',
            ]);
        }

        // Individual under company/contractor → store as patient-wise payment.
        if ($isOrgSource && ($data['payment_method'] ?? '') === 'individual') {
            $patient = Patient::query()->find($data['patient_id'] ?? null);
            if (! $patient) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_id' => 'Select a patient.',
                ]);
            }

            if ((int) $patient->company_id !== (int) ($data['company_id'] ?? 0)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_id' => 'Selected patient does not belong to this company.',
                ]);
            }

            if ($source === 'company' && $patient->contractor_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_id' => 'Selected patient belongs to a contractor. Use Company contractor source.',
                ]);
            }

            if ($source === 'contractor'
                && (int) $patient->contractor_id !== (int) ($data['contractor_id'] ?? 0)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patient_id' => 'Selected patient does not belong to this contractor.',
                ]);
            }

            $data['source_type'] = 'patient';
            $data['company_id'] = null;
            $data['contractor_id'] = null;
            $data['coverage_month'] = null;
            $data['amount'] = Amount::cast($data['amount'] ?? 0);
            $data['allocations'] = [[
                'patient_id' => (int) $data['patient_id'],
                'amount' => $data['amount'],
            ]];
        } elseif (($data['source_type'] ?? '') === 'patient') {
            $data['company_id'] = null;
            $data['contractor_id'] = null;
            $data['coverage_month'] = null;
        } elseif (($data['source_type'] ?? '') === 'company') {
            $data['patient_id'] = null;
            $data['contractor_id'] = null;
        } elseif (($data['source_type'] ?? '') === 'contractor') {
            $data['patient_id'] = null;
        } else {
            $data['patient_id'] = null;
            $data['company_id'] = null;
            $data['contractor_id'] = null;
            $data['coverage_month'] = null;
            $data['allocations'] = [];
        }

        unset($data['payment_method']);

        $data['amount'] = Amount::cast($data['amount'] ?? 0);
        if (! empty($data['allocations']) && is_array($data['allocations'])) {
            foreach ($data['allocations'] as $i => $row) {
                if (isset($row['amount'])) {
                    $data['allocations'][$i]['amount'] = Amount::cast($row['amount']);
                }
            }
        }

        return $data;
    }
}
