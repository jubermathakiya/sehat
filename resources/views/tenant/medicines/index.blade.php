@extends('layouts.tenant')
@section('title','Medicines')
@section('page_title', 'Medicines')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Medicines</h1>
            <p class="sehat-page-subtitle mb-0">View, add and manage medicine inventory</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="medicinesFilter">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search medicines" autocomplete="off">
                <button type="submit" class="btn btn-sehat-outline">Search</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medicine-purchases.create') }}" class="btn btn-sehat-outline"><i class="bi bi-upload"></i> Upload Bill</a>
            <a href="{{ route('tenant.medicine-inventory.dashboard') }}" class="btn btn-sehat-outline"><i class="bi bi-speedometer2"></i> Inventory Dashboard</a>
            <a href="{{ route('tenant.medicine-suppliers.index') }}" class="btn btn-sehat-outline"><i class="bi bi-truck"></i> Suppliers</a>
            <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-outline"><i class="bi bi-receipt"></i> Purchases</a>
            <a href="{{ route('tenant.pharmacy-reports.index') }}" class="btn btn-sehat-outline"><i class="bi bi-bar-chart"></i> Pharmacy Reports</a>
            <a href="{{ route('tenant.medicines.create') }}" class="btn btn-sehat-primary"><i class="bi bi-plus-lg"></i> Add Medicine</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medicines.index') }}"
         data-sehat-filter="#medicinesFilter"
         data-page="{{ $medicines->currentPage() }}">
        @include('tenant.medicines._table', ['medicines' => $medicines])
    </div>
</div>
@endsection
