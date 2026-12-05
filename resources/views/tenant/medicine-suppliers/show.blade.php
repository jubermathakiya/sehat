@extends('layouts.tenant')
@section('title', $supplier->name)
@section('page_title', $supplier->name)
@section('content')
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <h1 class="page-title mb-1">{{ $supplier->name }}</h1>
        <p class="text-muted mb-0">
            @include('partials.sehat-status-badge', ['status' => $supplier->status])
            · Outstanding: <strong>₹{{ number_format((float) $outstanding, 2) }}</strong>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-sehat-primary" data-bs-toggle="modal" data-bs-target="#paymentModal">
            <i class="bi bi-cash"></i> Record Payment
        </button>
        <a href="{{ route('tenant.medicine-suppliers.statement', $supplier) }}" class="btn btn-sehat-outline">
            <i class="bi bi-journal-text"></i> Statement
        </a>
        <a href="{{ route('tenant.medicine-suppliers.edit', $supplier) }}" class="btn btn-sehat-outline">
            <i class="bi bi-pencil"></i> Edit
        </a>
        <a href="{{ route('tenant.medicine-suppliers.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
</div>

<div class="sehat-stat-grid mb-4">
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon teal"><i class="bi bi-receipt"></i></div>
        <div class="sehat-stat-label">Purchases</div>
        <div class="sehat-stat-value">{{ $supplier->purchases_count ?? 0 }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon navy"><i class="bi bi-currency-rupee"></i></div>
        <div class="sehat-stat-label">Total purchases</div>
        <div class="sehat-stat-value">₹{{ number_format((float) $supplier->total_purchases, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon orange"><i class="bi bi-wallet2"></i></div>
        <div class="sehat-stat-label">Total payments</div>
        <div class="sehat-stat-value">₹{{ number_format((float) $supplier->total_payments, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon teal"><i class="bi bi-exclamation-circle"></i></div>
        <div class="sehat-stat-label">Outstanding</div>
        <div class="sehat-stat-value">₹{{ number_format((float) $outstanding, 2) }}</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="sehat-card mb-3">
            <h5 class="mb-3">Profile</h5>
            <div class="mb-2">
                <div class="text-muted small">Contact person</div>
                <div>{{ $supplier->contact_person ?: '—' }}</div>
            </div>
            <div class="mb-2">
                <div class="text-muted small">Mobile</div>
                <div>{{ $supplier->mobile ?: '—' }}</div>
            </div>
            <div class="mb-2">
                <div class="text-muted small">Email</div>
                <div>{{ $supplier->email ?: '—' }}</div>
            </div>
            <div class="mb-2">
                <div class="text-muted small">GST</div>
                <div>{{ $supplier->gst_number ?: '—' }}</div>
            </div>
            <div class="mb-2">
                <div class="text-muted small">Drug license</div>
                <div>{{ $supplier->drug_license_number ?: '—' }}</div>
            </div>
            <div>
                <div class="text-muted small">Address</div>
                <div>{{ $supplier->address ?: '—' }}</div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="sehat-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Recent purchases</h5>
                <a href="{{ route('tenant.medicine-purchases.index', ['supplier_id' => $supplier->id]) }}" class="btn btn-sehat-ghost btn-sm">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPurchases as $purchase)
                            <tr>
                                <td>
                                    <a href="{{ route('tenant.medicine-purchases.show', $purchase) }}" class="text-decoration-none">
                                        {{ $purchase->invoice_number ?: '#'.$purchase->id }}
                                    </a>
                                </td>
                                <td>{{ optional($purchase->invoice_date)->format('d-m-Y') ?: '—' }}</td>
                                <td>₹{{ number_format((float) $purchase->grand_total, 2) }}</td>
                                <td>@include('partials.sehat-status-badge', ['status' => $purchase->payment_status ?: 'unpaid'])</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="4" class="text-center text-muted">No purchases yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sehat-card mb-3">
            <h5 class="mb-3">Recent payments</h5>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Mode</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPayments as $payment)
                            <tr>
                                <td>{{ optional($payment->payment_date)->format('d-m-Y') }}</td>
                                <td>₹{{ number_format((float) $payment->amount, 2) }}</td>
                                <td>{{ str_replace('_', ' ', $payment->payment_mode) }}</td>
                                <td>{{ $payment->reference_number ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="4" class="text-center text-muted">No payments yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('tenant.medicine-suppliers._payment_form', [
    'supplier' => $supplier,
    'purchases' => $recentPurchases->where('payment_status', '!=', 'paid')->values(),
])
@endsection
