@extends('layouts.tenant')
@section('title','Medicine Batches')
@section('page_title', 'Medicine Batches')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Medicine Batches</h1>
            <p class="sehat-page-subtitle mb-0">Available stock by batch and expiry</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="batchesFilter">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search medicine / batch" autocomplete="off">
                <select name="status" class="form-select js-select2" data-placeholder="All statuses" data-allow-clear="true">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="expired" @selected(request('status') === 'expired')>Expired</option>
                    <option value="depleted" @selected(request('status') === 'depleted')>Depleted</option>
                </select>
                <select name="expiry" class="form-select js-select2" data-placeholder="Expiry filter" data-allow-clear="true">
                    <option value="">Any expiry</option>
                    <option value="expired" @selected(request('expiry') === 'expired')>Already expired</option>
                </select>
                <select name="expiry_days" class="form-select js-select2" data-placeholder="Expiring within" data-allow-clear="true">
                    <option value="">Expiring within…</option>
                    <option value="30" @selected(request('expiry_days') === '30')>30 days</option>
                    <option value="60" @selected(request('expiry_days') === '60')>60 days</option>
                    <option value="90" @selected(request('expiry_days') === '90')>90 days</option>
                </select>
                <select name="supplier_id" class="form-select js-select2" data-placeholder="All suppliers" data-allow-clear="true">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sehat-outline">Search</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medicine-inventory.dashboard') }}" class="btn btn-sehat-ghost">Dashboard</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medicine-inventory.batches') }}"
         data-sehat-filter="#batchesFilter"
         data-page="{{ $batches->currentPage() }}">
        @include('tenant.medicine-inventory._batches_table', ['batches' => $batches])
    </div>
</div>
@endsection
