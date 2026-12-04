<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\MedicineBatch;
use App\Models\Tenant\MedicinePurchase;
use App\Models\Tenant\MedicinePurchaseReturn;
use App\Models\Tenant\MedicinePurchaseReturnItem;
use App\Models\Tenant\MedicineStockTransaction;
use App\Models\Tenant\MedicineSupplier;
use App\Rules\IntegerAmount;
use App\Services\Tenant\Medicine\StockLedgerService;
use App\Services\Tenant\Medicine\SupplierAccountService;
use App\Support\Amount;
use App\Support\FinancialYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MedicinePurchaseReturnController extends Controller
{
    use HandlesAjax;

    public function __construct(
        protected StockLedgerService $stockLedger,
        protected SupplierAccountService $supplierAccounts,
    ) {}

    public function index(Request $request)
    {
        $query = MedicinePurchaseReturn::with(['supplier', 'purchase', 'creator'])
            ->latest('return_date')
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('return_number', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('return_date', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('return_date', '<=', $to);
        }

        $returns = $query->paginate(15)->withQueryString();
        $suppliers = MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->indexResponse(
            $request,
            'tenant.medicine-purchase-returns.index',
            'tenant.medicine-purchase-returns._table',
            compact('returns', 'suppliers')
        );
    }

    public function create(Request $request)
    {
        $suppliers = MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $purchases = MedicinePurchase::query()
            ->with('supplier')
            ->where('status', 'confirmed')
            ->when($request->get('supplier_id'), fn ($q, $id) => $q->where('supplier_id', $id))
            ->latest('invoice_date')
            ->limit(100)
            ->get(['id', 'supplier_id', 'invoice_number', 'invoice_date', 'grand_total']);

        $batches = MedicineBatch::query()
            ->with('medicine')
            ->where('quantity_available', '>', 0)
            ->when($request->get('supplier_id'), fn ($q, $id) => $q->where('supplier_id', $id))
            ->orderBy('expiry_date')
            ->limit(200)
            ->get();

        return view('tenant.medicine-purchase-returns.create', compact('suppliers', 'purchases', 'batches'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:tenant.medicine_suppliers,id'],
            'medicine_purchase_id' => [
                'nullable',
                Rule::exists('tenant.medicine_purchases', 'id')->where(function ($q) use ($request) {
                    $q->where('supplier_id', $request->input('supplier_id'))
                        ->where('status', 'confirmed')
                        ->where('financial_year', FinancialYear::selected());
                }),
            ],
            'return_date' => ['required', 'date'],
            'return_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('tenant.medicine_purchase_returns', 'return_number')
                    ->where(fn ($q) => $q->where('supplier_id', $request->input('supplier_id'))),
            ],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:tenant.medicines,id'],
            'items.*.medicine_batch_id' => ['nullable', 'exists:tenant.medicine_batches,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.rate' => ['required', IntegerAmount::required(0)],
        ]);

        $return = DB::connection('tenant')->transaction(function () use ($data) {
            $total = 0;
            $prepared = [];

            foreach ($data['items'] as $row) {
                $qty = (int) $row['quantity'];
                $rate = Amount::cast($row['rate']);
                $amount = $qty * $rate;
                $total += $amount;

                $batch = null;
                if (! empty($row['medicine_batch_id'])) {
                    $batch = MedicineBatch::query()->lockForUpdate()->findOrFail($row['medicine_batch_id']);

                    if ((int) $batch->medicine_id !== (int) $row['medicine_id']) {
                        throw ValidationException::withMessages([
                            'items' => 'Batch does not belong to the selected medicine.',
                        ]);
                    }

                    if ((int) $batch->quantity_available < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient batch stock for {$batch->batch_number}. Available: {$batch->quantity_available}.",
                        ]);
                    }
                }

                $prepared[] = [
                    'medicine_id' => (int) $row['medicine_id'],
                    'medicine_batch_id' => $batch?->id,
                    'quantity' => $qty,
                    'rate' => $rate,
                    'amount' => $amount,
                    'batch' => $batch,
                ];
            }

            $returnNumber = $data['return_number'] ?? $this->nextReturnNumber((int) $data['supplier_id']);

            $return = MedicinePurchaseReturn::create([
                'supplier_id' => $data['supplier_id'],
                'medicine_purchase_id' => $data['medicine_purchase_id'] ?? null,
                'return_number' => $returnNumber,
                'return_date' => $data['return_date'],
                'total_amount' => round($total, 2),
                'notes' => $data['notes'] ?? null,
                'status' => 'confirmed',
                'created_by' => auth('tenant')->id(),
            ]);

            foreach ($prepared as $row) {
                $item = MedicinePurchaseReturnItem::create([
                    'medicine_purchase_return_id' => $return->id,
                    'medicine_id' => $row['medicine_id'],
                    'medicine_batch_id' => $row['medicine_batch_id'],
                    'quantity' => $row['quantity'],
                    'rate' => $row['rate'],
                    'amount' => $row['amount'],
                ]);

                $medicine = $item->medicine()->firstOrFail();

                $this->stockLedger->decrease(
                    $medicine,
                    $row['quantity'],
                    MedicineStockTransaction::TYPE_PURCHASE_RETURN,
                    $row['batch'],
                    MedicinePurchaseReturnItem::class,
                    $item->id,
                    'Purchase return '.$return->return_number,
                    auth('tenant')->id()
                );
            }

            $this->supplierAccounts->postReturn($return->fresh(['supplier']), auth('tenant')->id());

            return $return->fresh(['items.medicine', 'items.batch', 'supplier', 'purchase']);
        });

        if ($this->wantsSehatAjax($request)) {
            return $this->ajaxSuccess('Purchase return confirmed.', [
                'return_id' => $return->id,
            ]);
        }

        return redirect()
            ->route('tenant.medicine-purchase-returns.index')
            ->with('success', 'Purchase return confirmed.');
    }

    protected function nextReturnNumber(int $supplierId): string
    {
        do {
            $number = 'RET'.now()->format('ymd').strtoupper(substr(uniqid(), -4));
        } while (
            MedicinePurchaseReturn::query()
                ->where('supplier_id', $supplierId)
                ->where('return_number', $number)
                ->exists()
        );

        return $number;
    }
}
