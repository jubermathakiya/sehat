@extends('layouts.tenant')
@section('title','Stock Ledger')
@section('page_title', 'Stock Ledger')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Stock Ledger</h1>
            <p class="sehat-page-subtitle mb-0">All stock movements across medicines and batches</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="stockLedgerFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search medicine / notes" autocomplete="off">
                <select name="type" class="form-select js-select2" data-placeholder="All types" data-allow-clear="true">
                    <option value="">All types</option>
                    <option value="purchase" @selected(request('type') === 'purchase')>Purchase</option>
                    <option value="purchase_return" @selected(request('type') === 'purchase_return')>Purchase return</option>
                    <option value="prescription" @selected(request('type') === 'prescription')>Prescription</option>
                    <option value="adjustment" @selected(request('type') === 'adjustment')>Adjustment</option>
                </select>
                <input type="text" name="from" value="{{ request('from') ? sehat_date(request('from')) : '' }}" class="form-control js-datepicker" placeholder="From" autocomplete="off">
                <input type="text" name="to" value="{{ request('to') ? sehat_date(request('to')) : '' }}" class="form-control js-datepicker" placeholder="To" autocomplete="off">
                <button type="submit" class="btn btn-sehat-outline">Search</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medicine-inventory.dashboard') }}" class="btn btn-sehat-ghost">Dashboard</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medicine-inventory.stock-ledger') }}"
         data-sehat-filter="#stockLedgerFilter"
         data-page="{{ $transactions->currentPage() }}">
        @include('tenant.medicine-inventory._stock_ledger_table', ['transactions' => $transactions])
    </div>
</div>
@endsection
