<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\MedicineSupplier;
use App\Models\Tenant\MedicineSupplierLedger;
use App\Rules\IntegerAmount;
use App\Services\Tenant\Medicine\SupplierAccountService;
use App\Support\Amount;
use App\Support\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicineSupplierController extends Controller
{
    use HandlesAjax;

    public function __construct(
        protected SupplierAccountService $supplierAccounts,
    ) {}

    public function index(Request $request)
    {
        $query = MedicineSupplier::query()->latest();

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('gst_number', 'like', "%{$q}%")
                    ->orWhere('contact_person', 'like', "%{$q}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $suppliers = $query->paginate(15)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.medicine-suppliers.index',
            'tenant.medicine-suppliers._table',
            compact('suppliers')
        );
    }

    public function create(Request $request)
    {
        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.medicine-suppliers._form_modal', [
                    'supplier' => null,
                    'mode' => 'create',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.medicine-suppliers.create');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $opening = (float) ($data['opening_balance'] ?? 0);
        $data['opening_balance'] = 0;
        $data['outstanding_balance'] = 0;

        $supplier = MedicineSupplier::create($data);

        if ($opening != 0.0) {
            $this->supplierAccounts->setOpeningBalance(
                $supplier,
                $opening,
                auth('tenant')->id()
            );
            $supplier->refresh();
        }

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Supplier created.', [
                'supplier_id' => $supplier->id,
            ]);
        }

        return redirect()
            ->route('tenant.medicine-suppliers.show', $supplier)
            ->with('success', 'Supplier created.');
    }

    public function show(MedicineSupplier $supplier)
    {
        $supplier->loadCount(['purchases', 'payments', 'returns']);

        $recentPurchases = $supplier->purchases()
            ->with('creator')
            ->latest('invoice_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $recentPayments = $supplier->payments()
            ->with('creator')
            ->latest('payment_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $outstanding = (float) $supplier->outstanding_balance;

        return view('tenant.medicine-suppliers.show', compact(
            'supplier',
            'recentPurchases',
            'recentPayments',
            'outstanding'
        ));
    }

    public function edit(Request $request, MedicineSupplier $supplier)
    {
        if ($this->wantsSehatAjax($request)) {
            return response()
                ->view('tenant.medicine-suppliers._form_modal', [
                    'supplier' => $supplier,
                    'mode' => 'edit',
                ])
                ->header('Cache-Control', 'no-store');
        }

        return view('tenant.medicine-suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, MedicineSupplier $supplier)
    {
        $data = $this->validated($request, $supplier);
        unset($data['opening_balance']);

        $supplier->update($data);

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Supplier updated.');
        }

        return redirect()
            ->route('tenant.medicine-suppliers.show', $supplier)
            ->with('success', 'Supplier updated.');
    }

    public function destroy(Request $request, MedicineSupplier $supplier)
    {
        if ($supplier->purchases()->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete supplier with purchase history.', [], 422);
            }

            return back()->with('error', 'Cannot delete supplier with purchase history.');
        }

        if ($supplier->payments()->exists() || $supplier->returns()->exists()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Cannot delete supplier with payments or returns.', [], 422);
            }

            return back()->with('error', 'Cannot delete supplier with payments or returns.');
        }

        $supplier->ledgerEntries()->delete();
        $supplier->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Supplier deleted.');
        }

        return redirect()
            ->route('tenant.medicine-suppliers.index')
            ->with('success', 'Supplier deleted.');
    }

    public function statement(Request $request, MedicineSupplier $supplier)
    {
        [$defaultFrom, $defaultTo] = FinancialYear::defaultRangeForFilters();
        $from = $request->filled('from') ? $request->get('from') : $defaultFrom;
        $to = $request->filled('to') ? $request->get('to') : $defaultTo;

        $entries = MedicineSupplierLedger::query()
            ->where('supplier_id', $supplier->id)
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.medicine-suppliers.statement',
            'tenant.medicine-suppliers._statement_table',
            compact('supplier', 'entries', 'from', 'to')
        );
    }

    public function storePayment(Request $request, MedicineSupplier $supplier)
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', IntegerAmount::required(1)],
            'payment_mode' => ['required', Rule::in(['cash', 'bank_transfer', 'cheque', 'online'])],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'medicine_purchase_id' => [
                'nullable',
                Rule::exists('tenant.medicine_purchases', 'id')
                    ->where(fn ($q) => $q->where('supplier_id', $supplier->id)
                        ->where('financial_year', FinancialYear::selected())),
            ],
        ]);

        $payment = $this->supplierAccounts->recordPayment([
            'supplier_id' => $supplier->id,
            'medicine_purchase_id' => $data['medicine_purchase_id'] ?? null,
            'payment_date' => $data['payment_date'],
            'amount' => Amount::cast($data['amount']),
            'payment_mode' => $data['payment_mode'],
            'reference_number' => $data['reference_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ], auth('tenant')->id());

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Payment recorded.', [
                'payment_id' => $payment->id,
                'outstanding_balance' => (float) $supplier->fresh()->outstanding_balance,
            ]);
        }

        return redirect()
            ->route('tenant.medicine-suppliers.show', $supplier)
            ->with('success', 'Payment recorded.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?MedicineSupplier $supplier = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'gst_number' => ['nullable', 'string', 'max:32'],
            'drug_license_number' => ['nullable', 'string', 'max:64'],
            'opening_balance' => ['nullable', IntegerAmount::optional(0)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if (array_key_exists('opening_balance', $data) && $data['opening_balance'] !== null && $data['opening_balance'] !== '') {
            $data['opening_balance'] = Amount::cast($data['opening_balance']);
        }

        return $data;
    }
}
