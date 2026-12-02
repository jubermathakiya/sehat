@extends('layouts.tenant')
@section('title','Pharmacy Reports')
@section('page_title', 'Pharmacy Reports')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Pharmacy Reports</h1>
        <p class="sehat-page-subtitle mb-0">Purchase, stock, expiry and supplier reports</p>
    </div>
    <a href="{{ route('tenant.medicine-inventory.dashboard') }}" class="btn btn-sehat-ghost">Inventory</a>
</div>

@php
    $reports = [
        ['route' => 'tenant.pharmacy-reports.purchases', 'icon' => 'bi-receipt', 'title' => 'Purchase Report', 'desc' => 'Confirmed invoices with GST and payment status'],
        ['route' => 'tenant.pharmacy-reports.stock', 'icon' => 'bi-capsule', 'title' => 'Stock Report', 'desc' => 'Active medicines, reorder levels and stock value'],
        ['route' => 'tenant.pharmacy-reports.batches', 'icon' => 'bi-box-seam', 'title' => 'Batch-wise Stock', 'desc' => 'Available quantities by batch and supplier'],
        ['route' => 'tenant.pharmacy-reports.expiry', 'icon' => 'bi-calendar-x', 'title' => 'Expiry Report', 'desc' => 'Batches expiring soon or already expired'],
        ['route' => 'tenant.pharmacy-reports.low-stock', 'icon' => 'bi-exclamation-triangle', 'title' => 'Low Stock', 'desc' => 'Medicines at or below reorder level'],
        ['route' => 'tenant.pharmacy-reports.supplier-purchases', 'icon' => 'bi-truck', 'title' => 'Supplier Purchases', 'desc' => 'Purchases grouped by supplier'],
        ['route' => 'tenant.pharmacy-reports.supplier-outstanding', 'icon' => 'bi-cash-stack', 'title' => 'Supplier Outstanding', 'desc' => 'Balances still payable to suppliers'],
        ['route' => 'tenant.pharmacy-reports.supplier-payments', 'icon' => 'bi-wallet2', 'title' => 'Supplier Payments', 'desc' => 'Payment history with mode and references'],
        ['route' => 'tenant.pharmacy-reports.supplier-ledger', 'icon' => 'bi-journal-text', 'title' => 'Supplier Ledger', 'desc' => 'Debit/credit ledger across suppliers'],
        ['route' => 'tenant.pharmacy-reports.purchase-returns', 'icon' => 'bi-arrow-return-left', 'title' => 'Purchase Returns', 'desc' => 'Returns to suppliers with amounts'],
        ['route' => 'tenant.pharmacy-reports.stock-movement', 'icon' => 'bi-arrow-left-right', 'title' => 'Stock Movement', 'desc' => 'All stock ledger transactions'],
    ];
@endphp

<div class="row g-3">
    @foreach($reports as $report)
        <div class="col-md-6 col-xl-4">
            <a href="{{ route($report['route']) }}" class="sehat-card d-block h-100 text-decoration-none text-reset">
                <div class="d-flex gap-3 align-items-start">
                    <div class="sehat-stat-icon teal flex-shrink-0"><i class="bi {{ $report['icon'] }}"></i></div>
                    <div>
                        <h2 class="h5 mb-1">{{ $report['title'] }}</h2>
                        <p class="text-muted small mb-0">{{ $report['desc'] }}</p>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection
