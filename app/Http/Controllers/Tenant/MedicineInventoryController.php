<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\MedicineBatch;
use App\Models\Tenant\MedicineStockTransaction;
use App\Models\Tenant\MedicineSupplier;
use App\Services\Tenant\Medicine\MedicineInventoryDashboardService;
use App\Support\FinancialYear;
use Illuminate\Http\Request;

class MedicineInventoryController extends Controller
{
    use HandlesAjax;

    public function __construct(
        protected MedicineInventoryDashboardService $dashboard,
    ) {}

    public function dashboard(Request $request)
    {
        [$defaultFrom, $defaultTo] = FinancialYear::defaultRangeForFilters();
        $from = $request->filled('from') ? $request->get('from') : $defaultFrom;
        $to = $request->filled('to') ? $request->get('to') : $defaultTo;
        $supplierId = $request->filled('supplier_id') ? (int) $request->get('supplier_id') : null;

        $summary = $this->dashboard->summary($from, $to, $supplierId);
        $suppliers = MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->indexResponse(
            $request,
            'tenant.medicine-inventory.dashboard',
            'tenant.medicine-inventory._dashboard',
            compact('summary', 'suppliers', 'from', 'to', 'supplierId')
        );
    }

    public function batches(Request $request)
    {
        $query = MedicineBatch::with(['medicine', 'supplier'])
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('batch_number', 'like', "%{$q}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$q}%"));
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($request->get('expiry') === 'expired') {
            $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<', now()->toDateString());
        } elseif ($request->filled('expiry_days')) {
            $days = (int) $request->get('expiry_days');
            $query->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString());
        }

        if ($medicineId = $request->get('medicine_id')) {
            $query->where('medicine_id', $medicineId);
        }

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        $batches = $query->paginate(15)->withQueryString();
        $suppliers = MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->indexResponse(
            $request,
            'tenant.medicine-inventory.batches',
            'tenant.medicine-inventory._batches_table',
            compact('batches', 'suppliers')
        );
    }

    public function stockLedger(Request $request)
    {
        $query = MedicineStockTransaction::with(['medicine', 'batch', 'creator'])
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function ($builder) use ($q) {
                $builder->where('notes', 'like', "%{$q}%")
                    ->orWhere('type', 'like', "%{$q}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('batch', fn ($b) => $b->where('batch_number', 'like', "%{$q}%"));
            });
        }

        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }

        if ($medicineId = $request->get('medicine_id')) {
            $query->where('medicine_id', $medicineId);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $transactions = $query->paginate(15)->withQueryString();

        return $this->indexResponse(
            $request,
            'tenant.medicine-inventory.stock-ledger',
            'tenant.medicine-inventory._stock_ledger_table',
            compact('transactions')
        );
    }
}
