@extends('layouts.tenant')
@section('title','Inventory Dashboard')
@section('page_title', 'Inventory Dashboard')
@section('content')
<div class="sehat-card sehat-list-panel mb-3">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Inventory Dashboard</h1>
            <p class="sehat-page-subtitle mb-0">Purchase, stock, expiry and supplier overview</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="inventoryDashFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                <input type="text" name="from" value="{{ $from ? sehat_date($from) : '' }}" class="form-control js-datepicker" placeholder="From" autocomplete="off">
                <input type="text" name="to" value="{{ $to ? sehat_date($to) : '' }}" class="form-control js-datepicker" placeholder="To" autocomplete="off">
                <select name="supplier_id" class="form-select js-select2" data-placeholder="All suppliers" data-allow-clear="true">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) $supplierId === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sehat-outline">Apply</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medicine-purchases.create') }}" class="btn btn-sehat-primary"><i class="bi bi-upload"></i> Upload Bill</a>
        </div>
    </div>
</div>

<div id="sehat-list"
     data-sehat-list
     data-url="{{ route('tenant.medicine-inventory.dashboard') }}"
     data-sehat-filter="#inventoryDashFilter">
    @include('tenant.medicine-inventory._dashboard', compact('summary', 'from', 'to', 'supplierId'))
</div>
@endsection
