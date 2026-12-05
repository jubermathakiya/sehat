@extends('layouts.tenant')
@section('title','Medicine Purchases')
@section('page_title', 'Medicine Purchases')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Medicine Purchases</h1>
            <p class="sehat-page-subtitle mb-0">Upload bills, review drafts and track confirmed purchases</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="purchasesFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search invoice / supplier" autocomplete="off">
                <select name="status" class="form-select js-select2" data-placeholder="All statuses" data-allow-clear="true">
                    <option value="">All statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>
                <select name="supplier_id" class="form-select js-select2" data-placeholder="All suppliers" data-allow-clear="true">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="from" value="{{ request('from') ? sehat_date(request('from')) : '' }}" class="form-control js-datepicker" placeholder="From" autocomplete="off">
                <input type="text" name="to" value="{{ request('to') ? sehat_date(request('to')) : '' }}" class="form-control js-datepicker" placeholder="To" autocomplete="off">
                <button type="submit" class="btn btn-sehat-outline">Search</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medicine-purchase-returns.index') }}" class="btn btn-sehat-outline"><i class="bi bi-arrow-return-left"></i> Returns</a>
            <a href="{{ route('tenant.medicine-purchases.create') }}" class="btn btn-sehat-primary"><i class="bi bi-upload"></i> Upload Bill</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medicine-purchases.index') }}"
         data-sehat-filter="#purchasesFilter"
         data-page="{{ $purchases->currentPage() }}">
        @include('tenant.medicine-purchases._table', ['purchases' => $purchases])
    </div>
</div>
@endsection
