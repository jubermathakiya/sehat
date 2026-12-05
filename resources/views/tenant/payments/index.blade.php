@extends('layouts.tenant')
@section('title', 'Payments')
@section('page_title', 'Payments')
@section('content')
@php
    $activeFilterCount = collect(['source_type', 'payment_mode', 'from', 'to'])
        ->filter(fn ($key) => filled(request($key)))
        ->count();
@endphp
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Payments</h1>
            <p class="sehat-page-subtitle mb-0">Record patient, company, contractor and other receipts</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="paymentsFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search payments" autocomplete="off">

                <div class="sehat-filter-dropdown">
                    <button type="button"
                            class="btn btn-sehat-filter"
                            data-sehat-filter-toggle
                            aria-expanded="false"
                            aria-controls="paymentsFilterPanel"
                            title="Filter">
                        <i class="bi bi-sliders"></i>
                        <span class="sehat-filter-badge" data-sehat-filter-badge @if($activeFilterCount < 1) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
                    </button>

                    <div class="sehat-filter-panel"
                         id="paymentsFilterPanel"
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
                                <label class="form-label" for="filter_source_type">Source</label>
                                <select id="filter_source_type" name="source_type" class="form-select js-select2" data-placeholder="All sources" data-allow-clear="true">
                                    <option value="">All sources</option>
                                    @foreach(\App\Models\Tenant\Payment::SOURCE_TYPES as $value => $label)
                                        <option value="{{ $value }}" @selected(request('source_type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_payment_mode">Mode</label>
                                <select id="filter_payment_mode" name="payment_mode" class="form-select js-select2" data-placeholder="All modes" data-allow-clear="true">
                                    <option value="">All modes</option>
                                    @foreach(\App\Models\Tenant\Payment::PAYMENT_MODES as $value => $label)
                                        <option value="{{ $value }}" @selected(request('payment_mode') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label">Date range</label>
                                @include('partials.sehat-daterange')
                            </div>
                        </div>
                        <div class="sehat-filter-panel-footer">
                            <button type="button" class="btn btn-sehat-outline" data-sehat-filter-reset>Clear All</button>
                            <button type="submit" class="btn btn-sehat-primary">Apply Filter</button>
                        </div>
                    </div>
                </div>
            </form>
            <a href="{{ route('tenant.payments.month-clearance') }}" class="btn btn-sehat-ghost">
                <i class="bi bi-calendar3"></i> Month-wise clearance
            </a>
            <a href="{{ route('tenant.payments.create') }}" class="btn btn-sehat-primary">
                <i class="bi bi-plus-lg"></i> Record payment
            </a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.payments.index') }}"
         data-sehat-filter="#paymentsFilter"
         data-page="{{ $payments->currentPage() }}">
        @include('tenant.payments._table', ['payments' => $payments])
    </div>
</div>
@endsection
