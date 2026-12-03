@extends('layouts.tenant')
@section('title', 'Expenses')
@section('page_title', 'Expenses')
@section('content')
@php
    $activeFilterCount = collect(['expense_category_id', 'payment_mode', 'from', 'to'])
        ->filter(fn ($key) => filled(request($key)))
        ->count();
@endphp
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Expenses</h1>
            <p class="sehat-page-subtitle mb-0">Record and manage outgoing business payments</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="expensesFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search expenses" autocomplete="off">

                <div class="sehat-filter-dropdown">
                    <button type="button"
                            class="btn btn-sehat-filter"
                            data-sehat-filter-toggle
                            aria-expanded="false"
                            aria-controls="expensesFilterPanel"
                            title="Filter">
                        <i class="bi bi-sliders"></i>
                        <span class="sehat-filter-badge" data-sehat-filter-badge @if($activeFilterCount < 1) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
                    </button>

                    <div class="sehat-filter-panel"
                         id="expensesFilterPanel"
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
                                <label class="form-label" for="filter_expense_category_id">Category</label>
                                <select id="filter_expense_category_id" name="expense_category_id" class="form-select js-select2" data-placeholder="All categories" data-allow-clear="true">
                                    <option value="">All categories</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) request('expense_category_id') === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_expense_payment_mode">Mode</label>
                                <select id="filter_expense_payment_mode" name="payment_mode" class="form-select js-select2" data-placeholder="All modes" data-allow-clear="true">
                                    <option value="">All modes</option>
                                    @foreach(\App\Models\Tenant\Expense::PAYMENT_MODES as $value => $label)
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
            <a href="{{ route('tenant.expense-categories.index') }}" class="btn btn-sehat-ghost">Categories</a>
            <button type="button"
                    class="btn btn-sehat-primary"
                    data-sehat-modal-open
                    data-sehat-modal="#sehatFormModal"
                    data-url="{{ route('tenant.expenses.create') }}"
                    data-title="Add Expense">
                <i class="bi bi-plus-lg"></i> Add expense
            </button>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.expenses.index') }}"
         data-sehat-filter="#expensesFilter"
         data-page="{{ $expenses->currentPage() }}">
        @include('tenant.expenses._table', ['expenses' => $expenses])
    </div>
</div>

<div class="modal fade" id="sehatFormModal" tabindex="-1" aria-labelledby="sehatFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sehatFormModalLabel" data-sehat-modal-title>Expense</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" data-sehat-modal-body></div>
        </div>
    </div>
</div>
@endsection
