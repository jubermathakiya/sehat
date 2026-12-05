@extends('layouts.tenant')
@section('title', 'Expense Report')
@section('page_title', 'Expense Report')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Expense Report</h1>
            <p class="sehat-page-subtitle mb-0">Total ₹{{ number_format($total, 2) }} · {{ sehat_date($from) }} to {{ sehat_date($to) }}</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="reportFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                @include('partials.sehat-daterange', ['from' => $from, 'to' => $to])
            </form>
            <a href="{{ route('tenant.finance-reports.index') }}" class="btn btn-sehat-ghost">Back</a>
        </div>
    </div>
    <div id="sehat-list" data-sehat-list data-url="{{ route('tenant.finance-reports.expenses') }}" data-sehat-filter="#reportFilter" data-page="{{ $rows->currentPage() }}">
        @include('tenant.finance-reports._expenses_table', compact('rows'))
    </div>
</div>
@endsection
