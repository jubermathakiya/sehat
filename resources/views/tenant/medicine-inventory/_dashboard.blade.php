@php
    $purchase = $summary['purchase'] ?? [];
    $inventory = $summary['inventory'] ?? [];
    $expiry = $summary['expiry'] ?? [];
    $supplierStats = $summary['suppliers'] ?? [];
    $recent = $summary['recent_purchases'] ?? collect();
@endphp

<div class="mb-3">
    <h2 class="h6 text-muted text-uppercase mb-2">Purchases (period)</h2>
    <div class="sehat-stat-grid">
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-receipt"></i></div>
            <div class="sehat-stat-label">Invoices</div>
            <div class="sehat-stat-value">{{ $purchase['invoices'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon navy"><i class="bi bi-currency-rupee"></i></div>
            <div class="sehat-stat-label">Purchase amount</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($purchase['amount'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-wallet2"></i></div>
            <div class="sehat-stat-label">Paid on invoices</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($purchase['paid'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-hourglass-split"></i></div>
            <div class="sehat-stat-label">Invoice outstanding</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($purchase['outstanding'] ?? 0), 2) }}</div>
        </div>
    </div>
</div>

<div class="mb-3">
    <h2 class="h6 text-muted text-uppercase mb-2">Inventory</h2>
    <div class="sehat-stat-grid">
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon navy"><i class="bi bi-capsule"></i></div>
            <div class="sehat-stat-label">Active medicines</div>
            <div class="sehat-stat-value">{{ $inventory['medicines'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-boxes"></i></div>
            <div class="sehat-stat-label">Stock units</div>
            <div class="sehat-stat-value">{{ number_format((int) ($inventory['stock_units'] ?? 0)) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-graph-up"></i></div>
            <div class="sehat-stat-label">Stock value</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($inventory['stock_value'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon navy"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="sehat-stat-label">Low / out of stock</div>
            <div class="sehat-stat-value">{{ ($inventory['low_stock'] ?? 0) }} / {{ ($inventory['out_of_stock'] ?? 0) }}</div>
        </div>
    </div>
</div>

<div class="mb-3">
    <h2 class="h6 text-muted text-uppercase mb-2">Expiry &amp; suppliers</h2>
    <div class="sehat-stat-grid">
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-calendar-x"></i></div>
            <div class="sehat-stat-label">Expiring 30 / 60 / 90 days</div>
            <div class="sehat-stat-value">{{ $expiry['days_30'] ?? 0 }} / {{ $expiry['days_60'] ?? 0 }} / {{ $expiry['days_90'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon navy"><i class="bi bi-x-octagon"></i></div>
            <div class="sehat-stat-label">Expired batches</div>
            <div class="sehat-stat-value">{{ $expiry['expired'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-truck"></i></div>
            <div class="sehat-stat-label">Active suppliers</div>
            <div class="sehat-stat-value">{{ $supplierStats['total'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-cash-stack"></i></div>
            <div class="sehat-stat-label">Supplier outstanding</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($supplierStats['outstanding'] ?? 0), 2) }}</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="sehat-card sehat-list-panel">
            <div class="sehat-list-toolbar mb-2">
                <div class="sehat-list-heading">
                    <h2 class="page-title">Recent purchases</h2>
                    <p class="sehat-page-subtitle mb-0">Latest confirmed invoices</p>
                </div>
                <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-ghost btn-sm">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Date</th>
                            <th>Supplier</th>
                            <th>Total</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $purchase)
                            <tr>
                                <td>
                                    <a href="{{ route('tenant.medicine-purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">
                                        {{ $purchase->invoice_number ?: '#'.$purchase->id }}
                                    </a>
                                </td>
                                <td>{{ optional($purchase->invoice_date)->format('d-m-Y') ?: '—' }}</td>
                                <td>{{ $purchase->supplier?->name ?: '—' }}</td>
                                <td>₹{{ number_format((float) $purchase->grand_total, 2) }}</td>
                                <td>@include('partials.sehat-status-badge', ['status' => $purchase->payment_status ?: 'unpaid'])</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="5" class="text-center text-muted">No confirmed purchases</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="sehat-card mb-3">
            <h5 class="mb-3">Top suppliers</h5>
            @forelse(($supplierStats['top'] ?? collect()) as $top)
                <div class="d-flex justify-content-between align-items-start border-bottom py-2">
                    <div>
                        <a href="{{ route('tenant.medicine-suppliers.show', $top) }}" class="fw-semibold text-decoration-none">{{ $top->name }}</a>
                        <div class="small text-muted">Purchases ₹{{ number_format((float) $top->total_purchases, 2) }}</div>
                    </div>
                    <div class="text-end small">
                        <div class="text-muted">Due</div>
                        <strong>₹{{ number_format((float) $top->outstanding_balance, 2) }}</strong>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">No suppliers yet</p>
            @endforelse
        </div>
        <div class="sehat-card">
            <h5 class="mb-3">Quick links</h5>
            <div class="d-grid gap-2">
                <a href="{{ route('tenant.medicine-inventory.batches') }}" class="btn btn-sehat-outline btn-sm text-start"><i class="bi bi-box-seam me-1"></i> Batches</a>
                <a href="{{ route('tenant.medicine-inventory.stock-ledger') }}" class="btn btn-sehat-outline btn-sm text-start"><i class="bi bi-journal-text me-1"></i> Stock ledger</a>
                <a href="{{ route('tenant.medicine-purchase-returns.index') }}" class="btn btn-sehat-outline btn-sm text-start"><i class="bi bi-arrow-return-left me-1"></i> Purchase returns</a>
                <a href="{{ route('tenant.pharmacy-reports.index') }}" class="btn btn-sehat-outline btn-sm text-start"><i class="bi bi-bar-chart me-1"></i> Pharmacy reports</a>
            </div>
        </div>
    </div>
</div>
