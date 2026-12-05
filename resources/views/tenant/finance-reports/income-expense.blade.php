@extends('layouts.tenant')
@section('title', 'Income vs Expense')
@section('page_title', 'Income vs Expense')
@section('content')
<div class="sehat-list-toolbar mb-3">
    <div class="sehat-list-heading">
        <h1 class="page-title">Income vs Expense</h1>
        <p class="sehat-page-subtitle mb-0">{{ sehat_date($from) }} to {{ sehat_date($to) }}</p>
    </div>
    <div class="sehat-list-controls">
        <form class="sehat-list-filters" method="GET" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
            @include('partials.sehat-daterange', ['from' => $from, 'to' => $to])
            <button type="submit" class="btn btn-sehat-outline">Apply</button>
        </form>
        <a href="{{ route('tenant.finance-reports.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
</div>

<div class="sehat-stat-grid mb-4">
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Total income</div>
        <div class="sehat-stat-value">₹{{ number_format($totalIncome, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Total expenses</div>
        <div class="sehat-stat-value">₹{{ number_format($totalExpense, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Net</div>
        <div class="sehat-stat-value">₹{{ number_format($totalIncome - $totalExpense, 2) }}</div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="sehat-card">
            <h2 class="h5 mb-3">Income by source</h2>
            <div class="table-responsive">
                <table class="table sehat-table sehat-table-ref mb-0">
                    <thead>
                        <tr>
                            <th class="text-start">Source</th>
                            <th class="text-center">Count</th>
                            <th class="text-center">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomeBySource as $row)
                            <tr>
                                <td class="text-start">{{ \App\Models\Tenant\Payment::SOURCE_TYPES[$row->source_type] ?? $row->source_type }}</td>
                                <td class="text-center">{{ $row->count }}</td>
                                <td class="text-center">₹{{ number_format((float) $row->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">No income</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="sehat-card">
            <h2 class="h5 mb-3">Expenses by category</h2>
            <div class="table-responsive">
                <table class="table sehat-table sehat-table-ref mb-0">
                    <thead>
                        <tr>
                            <th class="text-start">Category</th>
                            <th class="text-center">Count</th>
                            <th class="text-center">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenseByCategory as $row)
                            <tr>
                                <td class="text-start">{{ $row->category }}</td>
                                <td class="text-center">{{ $row->count }}</td>
                                <td class="text-center">₹{{ number_format((float) $row->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">No expenses</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
