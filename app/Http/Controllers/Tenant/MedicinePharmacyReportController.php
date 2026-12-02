<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Concerns\HandlesAjax;
use App\Http\Controllers\Controller;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicineBatch;
use App\Models\Tenant\MedicinePurchase;
use App\Models\Tenant\MedicinePurchaseReturn;
use App\Models\Tenant\MedicineStockTransaction;
use App\Models\Tenant\MedicineSupplier;
use App\Models\Tenant\MedicineSupplierLedger;
use App\Models\Tenant\MedicineSupplierPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicinePharmacyReportController extends Controller
{
    use HandlesAjax;

    public function index()
    {
        return view('tenant.pharmacy-reports.index');
    }

    public function purchases(Request $request)
    {
        $query = MedicinePurchase::with('supplier')
            ->where('status', 'confirmed')
            ->latest('invoice_date')
            ->latest('id');

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('invoice_number', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        $this->applyDateRange($query, $request, 'invoice_date');

        return $this->reportResponse(
            $request,
            'purchases',
            'Purchase Report',
            $query,
            ['Invoice No', 'Date', 'Supplier', 'Subtotal', 'GST', 'Grand Total', 'Paid', 'Outstanding', 'Payment Status'],
            function (MedicinePurchase $row) {
                return [
                    $row->invoice_number,
                    optional($row->invoice_date)->toDateString(),
                    $row->supplier?->name,
                    $row->subtotal,
                    $row->gst_amount,
                    $row->grand_total,
                    $row->paid_amount,
                    $row->outstanding_amount,
                    $row->payment_status,
                ];
            },
            ['suppliers' => $this->activeSuppliers()]
        );
    }

    public function stock(Request $request)
    {
        $query = Medicine::query()
            ->where('status', 'active')
            ->orderBy('name');

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('manufacturer', 'like', "%{$q}%")
                    ->orWhere('composition', 'like', "%{$q}%");
            });
        }

        return $this->reportResponse(
            $request,
            'stock',
            'Stock Report',
            $query,
            ['Medicine', 'Manufacturer', 'Pack', 'Stock', 'Reorder Level', 'MRP', 'Purchase Rate', 'Stock Value'],
            function (Medicine $row) {
                $rate = (float) ($row->purchase_rate ?? 0);

                return [
                    $row->name,
                    $row->manufacturer,
                    $row->pack_size ?: $row->unit,
                    $row->stock,
                    $row->reorder_level,
                    $row->mrp,
                    $row->purchase_rate,
                    round(((int) $row->stock) * $rate, 2),
                ];
            }
        );
    }

    public function batches(Request $request)
    {
        $query = MedicineBatch::with(['medicine', 'supplier'])
            ->orderBy('expiry_date')
            ->orderBy('id');

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('batch_number', 'like', "%{$q}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$q}%"));
            });
        }

        if ($request->boolean('available_only', true)) {
            $query->where('quantity_available', '>', 0);
        }

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        return $this->reportResponse(
            $request,
            'batches',
            'Batch-wise Stock Report',
            $query,
            ['Medicine', 'Batch', 'Expiry', 'Available', 'Purchased', 'MRP', 'Rate', 'Supplier', 'Status'],
            function (MedicineBatch $row) {
                return [
                    $row->medicine?->name,
                    $row->batch_number,
                    optional($row->expiry_date)->toDateString(),
                    $row->quantity_available,
                    $row->quantity_purchased,
                    $row->mrp,
                    $row->purchase_rate,
                    $row->supplier?->name,
                    $row->status,
                ];
            },
            ['suppliers' => $this->activeSuppliers()]
        );
    }

    public function expiry(Request $request)
    {
        $days = (int) $request->get('days', 90);
        $includeExpired = $request->boolean('include_expired', true);

        $query = MedicineBatch::with(['medicine', 'supplier'])
            ->where('quantity_available', '>', 0)
            ->whereNotNull('expiry_date')
            ->orderBy('expiry_date');

        if ($includeExpired) {
            $query->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString());
        } else {
            $query->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString());
        }

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('batch_number', 'like', "%{$q}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$q}%"));
            });
        }

        return $this->reportResponse(
            $request,
            'expiry',
            'Expiry Report',
            $query,
            ['Medicine', 'Batch', 'Expiry', 'Days Left', 'Available', 'Supplier', 'Status'],
            function (MedicineBatch $row) {
                $daysLeft = null;
                if ($row->expiry_date) {
                    $daysLeft = (int) now()->startOfDay()->diffInDays($row->expiry_date->copy()->startOfDay(), false);
                }

                return [
                    $row->medicine?->name,
                    $row->batch_number,
                    optional($row->expiry_date)->toDateString(),
                    $daysLeft,
                    $row->quantity_available,
                    $row->supplier?->name,
                    $daysLeft !== null && $daysLeft < 0 ? 'expired' : $row->status,
                ];
            },
            ['days' => $days]
        );
    }

    public function lowStock(Request $request)
    {
        $query = Medicine::query()
            ->where('status', 'active')
            ->where(function (Builder $builder) {
                $builder->whereColumn('stock', '<=', 'reorder_level')
                    ->orWhere('stock', '<=', 0);
            })
            ->orderBy('stock')
            ->orderBy('name');

        if ($q = $request->get('q')) {
            $query->where('name', 'like', "%{$q}%");
        }

        return $this->reportResponse(
            $request,
            'low-stock',
            'Low Stock Report',
            $query,
            ['Medicine', 'Manufacturer', 'Stock', 'Reorder Level', 'Shortage', 'Status'],
            function (Medicine $row) {
                $shortage = max(0, (int) $row->reorder_level - (int) $row->stock);

                return [
                    $row->name,
                    $row->manufacturer,
                    $row->stock,
                    $row->reorder_level,
                    $shortage,
                    $row->isOutOfStock() ? 'out_of_stock' : 'low_stock',
                ];
            }
        );
    }

    public function supplierPurchases(Request $request)
    {
        $query = MedicinePurchase::with('supplier')
            ->where('status', 'confirmed')
            ->latest('invoice_date')
            ->latest('id');

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('invoice_number', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        $this->applyDateRange($query, $request, 'invoice_date');

        return $this->reportResponse(
            $request,
            'supplier-purchases',
            'Supplier Purchases Report',
            $query,
            ['Supplier', 'Invoice No', 'Date', 'Grand Total', 'Paid', 'Outstanding', 'Payment Status'],
            function (MedicinePurchase $row) {
                return [
                    $row->supplier?->name,
                    $row->invoice_number,
                    optional($row->invoice_date)->toDateString(),
                    $row->grand_total,
                    $row->paid_amount,
                    $row->outstanding_amount,
                    $row->payment_status,
                ];
            },
            ['suppliers' => $this->activeSuppliers()]
        );
    }

    public function supplierOutstanding(Request $request)
    {
        $query = MedicineSupplier::query()
            ->where('outstanding_balance', '>', 0)
            ->orderByDesc('outstanding_balance');

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('gst_number', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        return $this->reportResponse(
            $request,
            'supplier-outstanding',
            'Supplier Outstanding Report',
            $query,
            ['Supplier', 'Mobile', 'GST', 'Total Purchases', 'Total Payments', 'Outstanding', 'Status'],
            function (MedicineSupplier $row) {
                return [
                    $row->name,
                    $row->mobile,
                    $row->gst_number,
                    $row->total_purchases,
                    $row->total_payments,
                    $row->outstanding_balance,
                    $row->status,
                ];
            }
        );
    }

    public function supplierPayments(Request $request)
    {
        $query = MedicineSupplierPayment::with(['supplier', 'purchase'])
            ->latest('payment_date')
            ->latest('id');

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('reference_number', 'like', "%{$q}%")
                    ->orWhere('payment_mode', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        $this->applyDateRange($query, $request, 'payment_date');

        return $this->reportResponse(
            $request,
            'supplier-payments',
            'Supplier Payments Report',
            $query,
            ['Date', 'Supplier', 'Amount', 'Mode', 'Reference', 'Invoice', 'Notes'],
            function (MedicineSupplierPayment $row) {
                return [
                    optional($row->payment_date)->toDateString(),
                    $row->supplier?->name,
                    $row->amount,
                    $row->payment_mode,
                    $row->reference_number,
                    $row->purchase?->invoice_number,
                    $row->notes,
                ];
            },
            ['suppliers' => $this->activeSuppliers()]
        );
    }

    public function supplierLedger(Request $request)
    {
        $query = MedicineSupplierLedger::with('supplier')
            ->orderBy('entry_date')
            ->orderBy('id');

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($type = $request->get('entry_type')) {
            $query->where('entry_type', $type);
        }

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('description', 'like', "%{$q}%")
                    ->orWhere('entry_type', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        $this->applyDateRange($query, $request, 'entry_date');

        return $this->reportResponse(
            $request,
            'supplier-ledger',
            'Supplier Ledger Report',
            $query,
            ['Date', 'Supplier', 'Type', 'Debit', 'Credit', 'Balance', 'Description'],
            function (MedicineSupplierLedger $row) {
                return [
                    optional($row->entry_date)->toDateString(),
                    $row->supplier?->name,
                    $row->entry_type,
                    $row->debit,
                    $row->credit,
                    $row->balance_after,
                    $row->description,
                ];
            },
            ['suppliers' => $this->activeSuppliers()]
        );
    }

    public function purchaseReturns(Request $request)
    {
        $query = MedicinePurchaseReturn::with(['supplier', 'purchase'])
            ->latest('return_date')
            ->latest('id');

        if ($supplierId = $request->get('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('return_number', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            });
        }

        $this->applyDateRange($query, $request, 'return_date');

        return $this->reportResponse(
            $request,
            'purchase-returns',
            'Purchase Returns Report',
            $query,
            ['Return No', 'Date', 'Supplier', 'Invoice', 'Amount', 'Status', 'Notes'],
            function (MedicinePurchaseReturn $row) {
                return [
                    $row->return_number,
                    optional($row->return_date)->toDateString(),
                    $row->supplier?->name,
                    $row->purchase?->invoice_number,
                    $row->total_amount,
                    $row->status,
                    $row->notes,
                ];
            },
            ['suppliers' => $this->activeSuppliers()]
        );
    }

    public function stockMovement(Request $request)
    {
        $query = MedicineStockTransaction::with(['medicine', 'batch', 'creator'])
            ->latest('id');

        if ($medicineId = $request->get('medicine_id')) {
            $query->where('medicine_id', $medicineId);
        }

        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }

        if ($q = $request->get('q')) {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('notes', 'like', "%{$q}%")
                    ->orWhere('type', 'like', "%{$q}%")
                    ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('batch', fn ($b) => $b->where('batch_number', 'like', "%{$q}%"));
            });
        }

        if ($from = $request->get('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $this->reportResponse(
            $request,
            'stock-movement',
            'Stock Movement Report',
            $query,
            ['Date', 'Medicine', 'Batch', 'Type', 'Qty', 'Before', 'After', 'Notes'],
            function (MedicineStockTransaction $row) {
                return [
                    optional($row->created_at)?->toDateTimeString(),
                    $row->medicine?->name,
                    $row->batch?->batch_number,
                    $row->type,
                    $row->quantity,
                    $row->quantity_before,
                    $row->quantity_after,
                    $row->notes,
                ];
            }
        );
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @param  callable(\Illuminate\Database\Eloquent\Model): array<int, mixed>  $mapper
     * @param  array<string, mixed>  $extra
     */
    protected function reportResponse(
        Request $request,
        string $slug,
        string $title,
        Builder $query,
        array $headers,
        callable $mapper,
        array $extra = []
    ) {
        $export = strtolower((string) $request->get('export', ''));

        if ($export === 'csv') {
            return $this->exportCsv($slug, $headers, $query->clone()->get()->map($mapper));
        }

        if ($export === 'pdf') {
            $rows = $query->clone()->limit(2000)->get()->map($mapper)->all();
            $pdf = Pdf::loadView('tenant.pharmacy-reports.pdf', [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
                'generatedAt' => now(),
                'filters' => $request->except(['export', 'page']),
            ])->setPaper('a4', 'landscape');

            return $pdf->download($slug.'-'.now()->format('Ymd_His').'.pdf');
        }

        $rows = $query->paginate(25)->withQueryString();
        $mapped = $rows->getCollection()->map($mapper);
        $rows->setCollection($mapped);

        $payload = array_merge([
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'slug' => $slug,
        ], $extra);

        return $this->indexResponse(
            $request,
            'tenant.pharmacy-reports.'.$slug,
            'tenant.pharmacy-reports._table',
            $payload
        );
    }

    protected function applyDateRange(Builder $query, Request $request, string $column): void
    {
        if ($from = $request->get('from')) {
            $query->whereDate($column, '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate($column, '<=', $to);
        }
    }

    /**
     * @return Collection<int, MedicineSupplier>
     */
    protected function activeSuppliers(): Collection
    {
        return MedicineSupplier::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    protected function exportCsv(string $slug, array $headers, Collection $rows): StreamedResponse
    {
        $filename = $slug.'-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM helps Excel open CSV correctly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_map(function ($value) {
                    if ($value === null) {
                        return '';
                    }

                    if (is_bool($value)) {
                        return $value ? '1' : '0';
                    }

                    return is_scalar($value) ? (string) $value : json_encode($value);
                }, $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
