<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Company;
use App\Models\Tenant\Contractor;
use App\Models\Tenant\Patient;
use App\Models\Tenant\Payment;
use App\Services\Tenant\Finance\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function outstandingPatients(Request $request)
    {
        $data = $request->validate([
            'source_type' => ['required', Rule::in(['patient', 'company', 'contractor'])],
            'patient_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'contractor_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Patient::query()
            ->where('outstanding_balance', '>', 0)
            ->orderBy('name')
            ->limit(50);

        if ($data['source_type'] === 'patient' && ! empty($data['patient_id'])) {
            $query->where('id', $data['patient_id']);
        }

        if ($data['source_type'] === 'company') {
            $query->where('company_id', $data['company_id'] ?? 0)
                ->whereNull('contractor_id');
        }

        if ($data['source_type'] === 'contractor') {
            $query->where('contractor_id', $data['contractor_id'] ?? 0);
        }

        if (! empty($data['q'])) {
            $q = $data['q'];
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('patient_code', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        return response()->json([
            'data' => $query->get([
                'id', 'name', 'patient_code', 'mobile', 'charges',
                'total_paid', 'outstanding_balance', 'company_id', 'contractor_id',
            ]),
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
                'patient_id' => $request->get('patient_id'),
                'company_id' => $request->get('company_id'),
                'contractor_id' => $request->get('contractor_id'),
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
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'source_type' => ['required', Rule::in(array_keys(Payment::SOURCE_TYPES))],
            'patient_id' => [
                Rule::requiredIf($request->input('source_type') === 'patient'),
                'nullable',
                'integer',
                'exists:tenant.patients,id',
            ],
            'company_id' => [
                Rule::requiredIf($request->input('source_type') === 'company'),
                'nullable',
                'integer',
                'exists:tenant.companies,id',
            ],
            'contractor_id' => [
                Rule::requiredIf($request->input('source_type') === 'contractor'),
                'nullable',
                'integer',
                'exists:tenant.contractors,id',
            ],
            'payer_name' => [
                Rule::requiredIf($request->input('source_type') === 'other'),
                'nullable',
                'string',
                'max:150',
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'payment_mode' => ['required', Rule::in(array_keys(Payment::PAYMENT_MODES))],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.patient_id' => ['required_with:allocations', 'integer', 'exists:tenant.patients,id'],
            'allocations.*.amount' => ['required_with:allocations', 'numeric', 'min:0.01'],
            'allocations.*.notes' => ['nullable', 'string', 'max:255'],
        ], [
            'payer_name.required_if' => 'Payer name is required for other payments.',
            'patient_id.required' => 'Select a patient.',
            'company_id.required' => 'Select a company.',
            'contractor_id.required' => 'Select a contractor.',
        ]);

        if (($data['source_type'] ?? '') === 'patient') {
            $data['company_id'] = null;
            $data['contractor_id'] = null;
        } elseif (($data['source_type'] ?? '') === 'company') {
            $data['patient_id'] = null;
            $data['contractor_id'] = null;
        } elseif (($data['source_type'] ?? '') === 'contractor') {
            $data['patient_id'] = null;
        } else {
            $data['patient_id'] = null;
            $data['company_id'] = null;
            $data['contractor_id'] = null;
        }

        return $data;
    }
}
