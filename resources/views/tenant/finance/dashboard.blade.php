@extends('layouts.tenant')
@section('title', 'Finance Dashboard')
@section('page_title', 'Finance Dashboard')
@section('content')
@php
    $s = $summary;
    $incomeLabels = [
        'patient' => 'Local / individual patients',
        'company' => 'Company patients',
        'contractor' => 'Company + contractor patients',
        'other' => 'Other payments',
    ];
@endphp

<div class="sehat-list-toolbar mb-3">
    <div class="sehat-list-heading">
        <h1 class="page-title">Finance Dashboard</h1>
        <p class="sehat-page-subtitle mb-0">Money received, spent, and still due for the selected dates</p>
    </div>
    <div class="sehat-list-controls">
        <form class="sehat-list-filters" method="GET" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
            @include('partials.sehat-daterange', ['from' => $s['from'], 'to' => $s['to'], 'placeholder' => 'Select dates'])
            <button type="submit" class="btn btn-sehat-outline">Apply</button>
        </form>
        <a href="{{ route('tenant.payments.create') }}" class="btn btn-sehat-primary"><i class="bi bi-plus-lg"></i> Record payment</a>
        <a href="{{ route('tenant.expenses.create') }}" class="btn btn-sehat-ghost"><i class="bi bi-plus-lg"></i> Add expense</a>
    </div>
</div>

<div class="sehat-stat-grid mb-4">
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon teal"><i class="bi bi-arrow-down-left"></i></div>
        <div class="sehat-stat-label">Received</div>
        <div class="sehat-stat-value">₹{{ number_format($s['total_income'], 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon orange"><i class="bi bi-arrow-up-right"></i></div>
        <div class="sehat-stat-label">Expense</div>
        <div class="sehat-stat-value">₹{{ number_format($s['total_expenses'], 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon navy"><i class="bi bi-piggy-bank"></i></div>
        <div class="sehat-stat-label">Balance</div>
        <div class="sehat-stat-value">₹{{ number_format($s['net_balance'], 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon teal"><i class="bi bi-hourglass-split"></i></div>
        <div class="sehat-stat-label">Due Amount</div>
        <div class="sehat-stat-value">₹{{ number_format($s['patient_outstanding'], 2) }}</div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="sehat-card h-100">
            <h2 class="h5 mb-1">Due Amount</h2>
            <p class="text-muted small mb-3">Pending payment by patient type</p>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Local patients</span>
                <strong>₹{{ number_format($s['local_outstanding'], 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Company patients</span>
                <strong>₹{{ number_format($s['company_outstanding'], 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2">
                <span class="text-muted">Company + contractor patients</span>
                <strong>₹{{ number_format($s['contractor_outstanding'], 2) }}</strong>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="sehat-card h-100">
            <h2 class="h5 mb-1">Received From</h2>
            <p class="text-muted small mb-3">Payments collected in the selected dates</p>
            @forelse(\App\Models\Tenant\Payment::SOURCE_TYPES as $key => $label)
                <div class="d-flex justify-content-between py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <span class="text-muted">{{ $incomeLabels[$key] ?? $label }}</span>
                    <strong>₹{{ number_format((float) ($s['income_by_source'][$key] ?? 0), 2) }}</strong>
                </div>
            @empty
                <p class="text-muted mb-0">No payments in these dates.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="sehat-card sehat-list-panel">
            <div class="sehat-list-toolbar mb-2">
                <div class="sehat-list-heading">
                    <h2 class="page-title">Latest payments</h2>
                </div>
                <a href="{{ route('tenant.payments.index') }}" class="btn btn-sehat-ghost btn-sm">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table sehat-table-ref mb-0">
                    <thead>
                        <tr>
                            <th class="text-center">Date</th>
                            <th class="text-start">Received from</th>
                            <th class="text-center">Amount</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($s['recent_payments'] as $payment)
                            <tr>
                                <td class="text-center">{{ $payment->payment_date?->format('d-m-Y') }}</td>
                                <td class="text-start">
                                    <a href="{{ route('tenant.payments.show', $payment) }}" class="sehat-link-strong">{{ $payment->displayPayer() }}</a>
                                    <div class="text-muted small">{{ $incomeLabels[$payment->source_type] ?? $payment->sourceTypeLabel() }}</div>
                                </td>
                                <td class="text-center">₹{{ number_format((float) $payment->amount, 2) }}</td>
                                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $payment->allocationStatus()])</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="4" class="text-center text-muted">No payments in these dates.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="sehat-card sehat-list-panel">
            <div class="sehat-list-toolbar mb-2">
                <div class="sehat-list-heading">
                    <h2 class="page-title">Latest expenses</h2>
                </div>
                <a href="{{ route('tenant.expenses.index') }}" class="btn btn-sehat-ghost btn-sm">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table sehat-table-ref mb-0">
                    <thead>
                        <tr>
                            <th class="text-center">Date</th>
                            <th class="text-start">Expense</th>
                            <th class="text-center">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($s['recent_expenses'] as $expense)
                            <tr>
                                <td class="text-center">{{ $expense->expense_date?->format('d-m-Y') }}</td>
                                <td class="text-start">
                                    <div class="fw-semibold">{{ $expense->title }}</div>
                                    <div class="text-muted small">{{ $expense->category?->name ?? 'Other' }}</div>
                                </td>
                                <td class="text-center">₹{{ number_format((float) $expense->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">No expenses in these dates.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
