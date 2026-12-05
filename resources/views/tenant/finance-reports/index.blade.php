@extends('layouts.tenant')
@section('title', 'Finance Reports')
@section('page_title', 'Finance Reports')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Finance Reports</h1>
        <p class="sehat-page-subtitle mb-0">Income, expenses, outstanding balances and ledgers</p>
    </div>
    <a href="{{ route('tenant.finance.dashboard') }}" class="btn btn-sehat-ghost">Finance dashboard</a>
</div>

@php
    $reports = [
        ['route' => 'tenant.finance-reports.income-expense', 'icon' => 'bi-pie-chart', 'title' => 'Income vs Expense', 'desc' => 'Period summary by payment source and expense category'],
        ['route' => 'tenant.payments.month-clearance', 'icon' => 'bi-calendar3', 'title' => 'Month-wise Clearance', 'desc' => 'Track which company/contractor months are cleared or pending'],
        ['route' => 'tenant.finance-reports.payments', 'icon' => 'bi-wallet2', 'title' => 'Payment History', 'desc' => 'All incoming receipts with source and mode'],
        ['route' => 'tenant.finance-reports.expenses', 'icon' => 'bi-cash-stack', 'title' => 'Expense Report', 'desc' => 'Outgoing payments by category and date'],
        ['route' => 'tenant.finance-reports.patient-outstanding', 'icon' => 'bi-people', 'title' => 'Patient Outstanding', 'desc' => 'Patients with unpaid balances'],
        ['route' => 'tenant.finance-reports.company-outstanding', 'icon' => 'bi-buildings', 'title' => 'Company Outstanding', 'desc' => 'Amounts due from companies'],
        ['route' => 'tenant.finance-reports.contractor-outstanding', 'icon' => 'bi-person-badge', 'title' => 'Contractor Outstanding', 'desc' => 'Amounts due from contractors'],
        ['route' => 'tenant.finance-reports.patient-ledger', 'icon' => 'bi-journal-text', 'title' => 'Patient Ledger', 'desc' => 'Credit and debit history across patients'],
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
