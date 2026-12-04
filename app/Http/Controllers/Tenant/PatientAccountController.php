<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Patient;
use App\Models\Tenant\PatientLedger;
use App\Rules\IntegerAmount;
use App\Services\Tenant\Finance\PatientAccountService;
use App\Services\Tenant\Finance\PaymentService;
use App\Support\Amount;
use App\Support\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientAccountController extends Controller
{
    use HandlesAjax;

    public function index(Request $request)
    {
        $query = Patient::query()
            ->with(['company:id,name', 'contractor:id,name'])
            ->where(function ($q) {
                $q->where('charges', '>', 0)
                    ->orWhere('total_paid', '>', 0)
                    ->orWhere('outstanding_balance', '>', 0);
            })
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('patient_code', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        if ($request->get('balance') === 'outstanding') {
            $query->where('outstanding_balance', '>', 0);
        } elseif ($request->get('balance') === 'settled') {
            $query->where('outstanding_balance', '<=', 0)->where('total_paid', '>', 0);
        }

        if ($companyId = $request->get('company_id')) {
            $query->where('company_id', $companyId);
        }

        if ($contractorId = $request->get('contractor_id')) {
            $query->where('contractor_id', $contractorId);
        }

        $accounts = $query->paginate(20)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.patient-accounts.index',
            'tenant.patient-accounts._table',
            compact('accounts')
        );
    }

    public function show(Request $request, Patient $patient)
    {
        $patient->load(['company:id,name', 'contractor:id,name']);

        [$defaultFrom, $defaultTo] = FinancialYear::defaultRangeForFilters();
        $from = $request->get('from', $defaultFrom);
        $to = $request->get('to', $defaultTo);

        $entriesQuery = PatientLedger::query()
            ->where('patient_id', $patient->id)
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        $entries = $entriesQuery->paginate(30)->withQueryString();

        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.patient-accounts._ledger_table', compact('entries', 'patient'))
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.patient-accounts.show', compact('patient', 'entries', 'from', 'to'));
    }

    public function storeAdjustment(Request $request, Patient $patient, PatientAccountService $accounts)
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'direction' => ['required', Rule::in(['debit', 'credit'])],
            'amount' => ['required', IntegerAmount::required(1)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $data['amount'] = Amount::cast($data['amount']);
        $data['entry_type'] = $data['direction'] === 'debit'
            ? PatientLedger::TYPE_ADJUSTMENT
            : PatientLedger::TYPE_CREDIT_NOTE;

        $accounts->recordAdjustment($patient, $data, $request->user('tenant')?->id);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Account adjustment saved.');
        }

        return redirect()
            ->route('tenant.patient-accounts.show', $patient)
            ->with('success', 'Account adjustment saved.');
    }

    public function storePayment(Request $request, Patient $patient, PaymentService $payments)
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', IntegerAmount::required(1)],
            'payment_mode' => ['required', Rule::in(array_keys(\App\Models\Tenant\Payment::PAYMENT_MODES))],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $payments->recordPatientPayment(
            $patient,
            Amount::cast($data['amount']),
            $data['payment_date'],
            $data['payment_mode'],
            $request->user('tenant')?->id,
            $data['reference_number'] ?? null,
            $data['notes'] ?? null
        );

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Payment recorded.');
        }

        return redirect()
            ->route('tenant.patient-accounts.show', $patient)
            ->with('success', 'Payment recorded.');
    }
}
