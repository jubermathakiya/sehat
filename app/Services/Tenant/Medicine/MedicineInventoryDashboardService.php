<?php

namespace App\Services\Tenant\Medicine;

use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicineBatch;
use App\Models\Tenant\MedicinePurchase;
use App\Models\Tenant\MedicineSupplier;
use App\Models\Tenant\MedicineSupplierPayment;
use Illuminate\Support\Carbon;

class MedicineInventoryDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(?string $from = null, ?string $to = null, ?int $supplierId = null): array
    {
        $from = $from ?: now()->startOfMonth()->toDateString();
        $to = $to ?: now()->toDateString();

        $purchases = MedicinePurchase::query()
            ->where('status', 'confirmed')
            ->whereBetween('invoice_date', [$from, $to]);

        if ($supplierId) {
            $purchases->where('supplier_id', $supplierId);
        }

        $purchaseAmount = (clone $purchases)->sum('grand_total');
        $paidAmount = (clone $purchases)->sum('paid_amount');
        $outstandingInvoices = (clone $purchases)->sum('outstanding_amount');

        $paymentsQuery = MedicineSupplierPayment::query()
            ->whereBetween('payment_date', [$from, $to]);
        if ($supplierId) {
            $paymentsQuery->where('supplier_id', $supplierId);
        }

        $medicines = Medicine::query()->where('status', 'active');
        $totalStock = (clone $medicines)->sum('stock');
        $stockValue = MedicineBatch::query()
            ->where('quantity_available', '>', 0)
            ->selectRaw('COALESCE(SUM(quantity_available * COALESCE(purchase_rate, 0)), 0) as value')
            ->value('value');

        $lowStock = Medicine::query()
            ->where('status', 'active')
            ->whereColumn('stock', '<=', 'reorder_level')
            ->where('stock', '>', 0)
            ->count();

        $outOfStock = Medicine::query()
            ->where('status', 'active')
            ->where('stock', '<=', 0)
            ->count();

        $today = Carbon::today();

        return [
            'filters' => compact('from', 'to', 'supplierId'),
            'purchase' => [
                'invoices' => (clone $purchases)->count(),
                'amount' => (float) $purchaseAmount,
                'paid' => (float) $paidAmount,
                'outstanding' => (float) $outstandingInvoices,
                'payments_recorded' => (float) $paymentsQuery->sum('amount'),
            ],
            'inventory' => [
                'medicines' => (clone $medicines)->count(),
                'stock_units' => (int) $totalStock,
                'stock_value' => (float) $stockValue,
                'low_stock' => $lowStock,
                'out_of_stock' => $outOfStock,
            ],
            'expiry' => [
                'days_30' => $this->expiringCount(0, 30),
                'days_60' => $this->expiringCount(0, 60),
                'days_90' => $this->expiringCount(0, 90),
                'expired' => MedicineBatch::query()
                    ->where('quantity_available', '>', 0)
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<', $today)
                    ->count(),
            ],
            'suppliers' => [
                'total' => MedicineSupplier::query()->where('status', 'active')->count(),
                'outstanding' => (float) MedicineSupplier::query()->sum('outstanding_balance'),
                'top' => MedicineSupplier::query()
                    ->orderByDesc('total_purchases')
                    ->limit(5)
                    ->get(['id', 'name', 'total_purchases', 'total_payments', 'outstanding_balance']),
            ],
            'recent_purchases' => MedicinePurchase::query()
                ->with('supplier')
                ->where('status', 'confirmed')
                ->latest('invoice_date')
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }

    protected function expiringCount(int $fromDays, int $toDays): int
    {
        $start = Carbon::today()->addDays($fromDays);
        $end = Carbon::today()->addDays($toDays);

        return MedicineBatch::query()
            ->where('quantity_available', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $start)
            ->whereDate('expiry_date', '<=', $end)
            ->count();
    }
}
