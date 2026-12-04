<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicinePurchase;
use App\Models\Tenant\MedicineSupplier;
use App\Rules\IntegerAmount;
use App\Services\Tenant\Medicine\BillExtractionService;
use App\Services\Tenant\Medicine\PurchaseConfirmationService;
use App\Services\Tenant\Medicine\SupplierAccountService;
use App\Support\MedicineNameMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MedicinePurchaseController extends Controller
{
    use HandlesAjax;

    public function __construct(
        protected BillExtractionService $extraction,
        protected PurchaseConfirmationService $confirmation,
        protected SupplierAccountService $supplierAccounts,
        protected MedicineNameMatcher $matcher,
    ) {}

    public function index(Request $request)
    {
        $query = MedicinePurchase::with(['supplier', 'creator'])
            ->latest('invoice_date')
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('invoice_number', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('invoice_date', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('invoice_date', '<=', $to);
        }

        $purchases = $query->paginate(15)->withQueryString();
        $suppliers = MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->indexResponse(
            $request,
            'tenant.medicine-purchases.index',
            'tenant.medicine-purchases._table',
            compact('purchases', 'suppliers')
        );
    }

    public function create()
    {
        return view('tenant.medicine-purchases.create');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $request->file('document');
        $tenantId = $this->tenantId();
        $path = $file->store("tenants/{$tenantId}/medicine-bills", 'public');

        $extracted = $this->extraction->extract($file);

        $purchase = MedicinePurchase::create([
            'status' => 'draft',
            'document_path' => $path,
            'document_original_name' => $file->getClientOriginalName(),
            'document_mime' => $file->getClientMimeType() ?: $file->getMimeType(),
            'extracted_data' => $extracted,
            'extraction_meta' => $extracted['meta'] ?? [],
            'created_by' => auth('tenant')->id(),
        ]);

        $supplier = $this->supplierAccounts->findOrCreateFromBill(
            $extracted['supplier'] ?? [],
            filled(data_get($extracted, 'supplier.name'))
        );

        $items = [];
        foreach ($extracted['items'] ?? [] as $item) {
            $name = trim((string) ($item['medicine_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $match = $this->matcher->match($name);
            $items[] = array_merge($item, [
                'medicine_id' => $match['medicine']?->id,
                'match_confidence' => $match['confidence'],
                'create_medicine' => $match['create'] || ! $match['medicine'],
            ]);
        }

        $purchase = $this->confirmation->saveDraft($purchase, [
            'supplier_id' => $supplier?->id,
            'create_supplier' => ! $supplier,
            'supplier' => $extracted['supplier'] ?? [],
            'invoice' => $extracted['invoice'] ?? [],
            'items' => $items,
            'notes' => null,
        ], auth('tenant')->id());

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Bill uploaded. Review the extracted details.', [
                'purchase_id' => $purchase->id,
                'redirect' => route('tenant.medicine-purchases.review', $purchase),
            ]);
        }

        return redirect()
            ->route('tenant.medicine-purchases.review', $purchase)
            ->with('success', 'Bill uploaded. Review the extracted details.');
    }

    public function review(MedicinePurchase $purchase)
    {
        if (! $purchase->isDraft()) {
            return redirect()
                ->route('tenant.medicine-purchases.show', $purchase)
                ->with('error', 'Only draft purchases can be reviewed.');
        }

        $purchase->load(['items.medicine', 'supplier']);
        $suppliers = MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'gst_number', 'mobile']);
        $medicines = Medicine::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'manufacturer', 'pack_size', 'hsn_code']);

        return view('tenant.medicine-purchases.review', compact('purchase', 'suppliers', 'medicines'));
    }

    public function updateDraft(Request $request, MedicinePurchase $purchase)
    {
        if (! $purchase->isDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Only draft purchases can be updated.',
            ]);
        }

        $data = $this->validatedDraft($request);

        $purchase = $this->confirmation->saveDraft($purchase, [
            'supplier_id' => $data['supplier_id'] ?? null,
            'create_supplier' => (bool) ($data['create_supplier'] ?? false),
            'supplier' => $data['supplier'] ?? [],
            'invoice' => $data['invoice'] ?? [],
            'items' => $data['items'] ?? [],
            'notes' => $data['notes'] ?? null,
        ], auth('tenant')->id());

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Draft saved.', [
                'purchase_id' => $purchase->id,
            ]);
        }

        return redirect()
            ->route('tenant.medicine-purchases.review', $purchase)
            ->with('success', 'Draft saved.');
    }

    public function confirm(Request $request, MedicinePurchase $purchase)
    {
        if ($request->boolean('save_first')) {
            $data = $this->validatedDraft($request);
            $purchase = $this->confirmation->saveDraft($purchase, [
                'supplier_id' => $data['supplier_id'] ?? null,
                'create_supplier' => (bool) ($data['create_supplier'] ?? false),
                'supplier' => $data['supplier'] ?? [],
                'invoice' => $data['invoice'] ?? [],
                'items' => $data['items'] ?? [],
                'notes' => $data['notes'] ?? null,
            ], auth('tenant')->id());
        }

        $purchase = $this->confirmation->confirm($purchase, auth('tenant')->id());

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Purchase confirmed. Stock and supplier ledger updated.', [
                'purchase_id' => $purchase->id,
                'redirect' => route('tenant.medicine-purchases.show', $purchase),
            ]);
        }

        return redirect()
            ->route('tenant.medicine-purchases.show', $purchase)
            ->with('success', 'Purchase confirmed. Stock and supplier ledger updated.');
    }

    public function show(MedicinePurchase $purchase)
    {
        $purchase->load([
            'items.medicine',
            'supplier',
            'creator',
            'confirmer',
            'payments',
        ]);

        return view('tenant.medicine-purchases.show', compact('purchase'));
    }

    public function destroy(Request $request, MedicinePurchase $purchase)
    {
        if (! $purchase->isDraft()) {
            if ($this->wantsSehatAjax($request)) {
                return $this->ajaxError('Confirmed purchases cannot be deleted.', [], 422);
            }

            return back()->with('error', 'Confirmed purchases cannot be deleted.');
        }

        if ($purchase->document_path) {
            Storage::disk('public')->delete($purchase->document_path);
        }

        $purchase->items()->delete();
        $purchase->delete();

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Draft purchase deleted.');
        }

        return redirect()
            ->route('tenant.medicine-purchases.index')
            ->with('success', 'Draft purchase deleted.');
    }

    public function checkDuplicate(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:tenant.medicine_suppliers,id'],
            'invoice_number' => ['required', 'string', 'max:255'],
            'exclude_id' => ['nullable', 'exists:tenant.medicine_purchases,id'],
        ]);

        $query = MedicinePurchase::allFinancialYears()
            ->where('supplier_id', $data['supplier_id'])
            ->where('invoice_number', $data['invoice_number'])
            ->where('status', '!=', 'cancelled');

        if (! empty($data['exclude_id'])) {
            $query->where('id', '!=', $data['exclude_id']);
        }

        $existing = $query->first(['id', 'status', 'invoice_date', 'grand_total']);

        return response()->json([
            'success' => true,
            'duplicate' => (bool) $existing,
            'purchase' => $existing,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedDraft(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['nullable', 'exists:tenant.medicine_suppliers,id'],
            'create_supplier' => ['nullable', 'boolean'],
            'supplier' => ['nullable', 'array'],
            'supplier.name' => ['nullable', 'string', 'max:255'],
            'supplier.contact_person' => ['nullable', 'string', 'max:255'],
            'supplier.mobile' => ['nullable', 'string', 'max:20'],
            'supplier.email' => ['nullable', 'email', 'max:255'],
            'supplier.address' => ['nullable', 'string'],
            'supplier.gst_number' => ['nullable', 'string', 'max:32'],
            'supplier.drug_license_number' => ['nullable', 'string', 'max:64'],
            'invoice' => ['nullable', 'array'],
            'invoice.invoice_number' => ['nullable', 'string', 'max:255'],
            'invoice.invoice_date' => ['nullable', 'date'],
            'invoice.invoice_type' => ['nullable', 'string', 'max:50'],
            'invoice.customer_name' => ['nullable', 'string', 'max:255'],
            'invoice.subtotal' => ['nullable', IntegerAmount::optional(0)],
            'invoice.total_discount' => ['nullable', IntegerAmount::optional(0)],
            'invoice.gst_amount' => ['nullable', IntegerAmount::optional(0)],
            'invoice.cgst' => ['nullable', IntegerAmount::optional(0)],
            'invoice.sgst' => ['nullable', IntegerAmount::optional(0)],
            'invoice.round_off' => ['nullable', IntegerAmount::optionalSigned()],
            'invoice.grand_total' => ['nullable', IntegerAmount::optional(0)],
            'invoice.payment_terms' => ['nullable', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.medicine_id' => ['nullable', 'exists:tenant.medicines,id'],
            'items.*.serial_number' => ['nullable', 'integer', 'min:1'],
            'items.*.medicine_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.hsn_code' => ['nullable', 'string', 'max:32'],
            'items.*.pack_size' => ['nullable', 'string', 'max:64'],
            'items.*.manufacturer' => ['nullable', 'string', 'max:255'],
            'items.*.mrp' => ['nullable', IntegerAmount::optional(0)],
            'items.*.batch_number' => ['nullable', 'string', 'max:64'],
            'items.*.expiry_date' => ['nullable', 'date'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.free_quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.purchase_rate' => ['nullable', IntegerAmount::optional(0)],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.line_amount' => ['nullable', IntegerAmount::optional(0)],
            'items.*.create_medicine' => ['nullable', 'boolean'],
            'items.*.match_confidence' => ['nullable', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    protected function tenantId(): int|string
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return app('currentTenant')->id;
        }

        $fromRequest = request()->attributes->get('tenant');
        if ($fromRequest && isset($fromRequest->id)) {
            return $fromRequest->id;
        }

        return (int) session('tenant_customer_id');
    }
}
