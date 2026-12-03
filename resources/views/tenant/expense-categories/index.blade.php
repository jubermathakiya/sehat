@extends('layouts.tenant')
@section('title', 'Expense categories')
@section('page_title', 'Expense categories')
@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="sehat-card">
            <h1 class="h5 mb-3">Add category</h1>
            <form method="POST"
                  action="{{ route('tenant.expense-categories.store') }}"
                  data-sehat-ajax
                  data-sehat-validate
                  data-sehat-list="#sehat-list"
                  data-loading-text="Saving…">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" data-sehat-required maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select js-select2" data-sehat-required data-placeholder="Status" data-allow-clear="false">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-sehat-primary">Save category</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="sehat-card sehat-list-panel">
            <div class="sehat-list-toolbar">
                <div class="sehat-list-heading">
                    <h1 class="page-title">Categories</h1>
                    <p class="sehat-page-subtitle mb-0">Organize business expenses</p>
                </div>
                <div class="sehat-list-controls">
                    <form class="sehat-list-filters" method="GET" data-sehat-filter id="categoriesFilter" role="search">
                        <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search" autocomplete="off">
                        <select name="status" class="form-select js-select2" data-placeholder="All statuses" data-allow-clear="true">
                            <option value="">All statuses</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                    </form>
                    <a href="{{ route('tenant.expenses.index') }}" class="btn btn-sehat-ghost">Back to expenses</a>
                </div>
            </div>
            <div id="sehat-list"
                 data-sehat-list
                 data-url="{{ route('tenant.expense-categories.index') }}"
                 data-sehat-filter="#categoriesFilter"
                 data-page="{{ $categories->currentPage() }}">
                @include('tenant.expense-categories._table', ['categories' => $categories])
            </div>
        </div>
    </div>
</div>
@endsection
