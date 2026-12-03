@extends('layouts.tenant')
@section('title', 'Patient accounts')
@section('page_title', 'Patient accounts')
@section('content')
@php
    $activeFilterCount = collect(['balance', 'company_id', 'contractor_id'])
        ->filter(fn ($key) => filled(request($key)))
        ->count();
@endphp
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Patient accounts</h1>
            <p class="sehat-page-subtitle mb-0">Credit, debit and outstanding balances by patient</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="accountsFilter" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search patients" autocomplete="off">

                <div class="sehat-filter-dropdown">
                    <button type="button"
                            class="btn btn-sehat-filter"
                            data-sehat-filter-toggle
                            aria-expanded="false"
                            aria-controls="accountsFilterPanel"
                            title="Filter">
                        <i class="bi bi-sliders"></i>
                        <span class="sehat-filter-badge" data-sehat-filter-badge @if($activeFilterCount < 1) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
                    </button>

                    <div class="sehat-filter-panel"
                         id="accountsFilterPanel"
                         data-sehat-filter-panel
                         aria-hidden="true">
                        <div class="sehat-filter-panel-header">
                            <h6 class="sehat-filter-panel-title">Filter by</h6>
                            <button type="button" class="btn-sehat-filter-close" data-sehat-filter-close aria-label="Close">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div class="sehat-filter-panel-body">
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_balance">Balance</label>
                                <select id="filter_balance" name="balance" class="form-select js-select2" data-placeholder="All balances" data-allow-clear="true">
                                    <option value="">All balances</option>
                                    <option value="outstanding" @selected(request('balance') === 'outstanding')>Outstanding</option>
                                    <option value="settled" @selected(request('balance') === 'settled')>Settled</option>
                                </select>
                            </div>
                        </div>
                        <div class="sehat-filter-panel-footer">
                            <button type="button" class="btn btn-sehat-outline" data-sehat-filter-reset>Clear All</button>
                            <button type="submit" class="btn btn-sehat-primary">Apply Filter</button>
                        </div>
                    </div>
                </div>
            </form>
            <a href="{{ route('tenant.payments.create') }}" class="btn btn-sehat-primary">
                <i class="bi bi-plus-lg"></i> Record payment
            </a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.patient-accounts.index') }}"
         data-sehat-filter="#accountsFilter"
         data-page="{{ $accounts->currentPage() }}">
        @include('tenant.patient-accounts._table', ['accounts' => $accounts])
    </div>
</div>
@endsection
