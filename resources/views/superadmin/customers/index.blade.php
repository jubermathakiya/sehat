@extends('layouts.superadmin')
@section('title', 'Customers')
@section('page_title', 'Customers')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Customers</h1>
            <p class="sehat-page-subtitle mb-0">Manage clinics and tenant databases</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="customersFilter">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search clinic, doctor, email, code" autocomplete="off">
                <select name="status" class="form-select js-select2" data-placeholder="All statuses" data-allow-clear="true">
                    <option value="">All statuses</option>
                    @foreach(['active','inactive','suspended','expired','failed','pending'] as $st)
                        <option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sehat-outline">Filter</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('superadmin.customers.create') }}" class="btn btn-sehat-primary"><i class="bi bi-plus-lg"></i> Add Customer</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('superadmin.customers.index') }}"
         data-sehat-filter="#customersFilter"
         data-page="{{ $customers->currentPage() }}">
        @include('superadmin.customers._table', ['customers' => $customers])
    </div>
</div>
@endsection
