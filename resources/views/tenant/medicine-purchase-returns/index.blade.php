@extends('layouts.tenant')
@section('title','Purchase Returns')
@section('page_title', 'Purchase Returns')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Purchase Returns</h1>
            <p class="sehat-page-subtitle mb-0">Return stock to suppliers and adjust ledgers</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="returnsFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search return / supplier" autocomplete="off">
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
            <a href="{{ route('tenant.medicine-purchase-returns.create') }}" class="btn btn-sehat-primary"><i class="bi bi-plus-lg"></i> New Return</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medicine-purchase-returns.index') }}"
         data-sehat-filter="#returnsFilter"
         data-page="{{ $returns->currentPage() }}">
        @include('tenant.medicine-purchase-returns._table', ['returns' => $returns])
    </div>
</div>
@endsection
