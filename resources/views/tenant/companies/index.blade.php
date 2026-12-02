@extends('layouts.tenant')
@section('title','Companies')
@section('page_title', 'Companies')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Companies</h1>
            <p class="sehat-page-subtitle mb-0">View, add and manage company records</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="companiesFilter" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search companies" autocomplete="off">
                <select name="status" class="form-select js-select2" data-placeholder="All statuses" data-allow-clear="true">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </form>
            <button type="button"
                    class="btn btn-sehat-primary"
                    data-sehat-modal-open
                    data-sehat-modal="#sehatFormModal"
                    data-url="{{ route('tenant.companies.create') }}"
                    data-title="Add Company">
                <i class="bi bi-plus-lg"></i> Add Company
            </button>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.companies.index') }}"
         data-sehat-filter="#companiesFilter"
         data-page="{{ $companies->currentPage() }}">
        @include('tenant.companies._table', ['companies' => $companies])
    </div>
</div>

{{-- Shared Bootstrap modal shell for Add / Edit --}}
<div class="modal fade" id="sehatFormModal" tabindex="-1" aria-labelledby="sehatFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sehatFormModalLabel" data-sehat-modal-title>Company</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" data-sehat-modal-body></div>
        </div>
    </div>
</div>
@endsection
