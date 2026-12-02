@extends('layouts.tenant')
@section('title','Contractors')
@section('page_title', 'Contractors')
@section('content')
@php
    $hasCompanyFilter = filled(request('company_id'));
    $hasStatusFilter = filled(request('status'));
    $activeFilterCount = ($hasCompanyFilter ? 1 : 0) + ($hasStatusFilter ? 1 : 0);
@endphp
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Contractors</h1>
            <p class="sehat-page-subtitle mb-0">View, add and manage contractor records</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="contractorsFilter" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search contractors" autocomplete="off">

                <div class="sehat-filter-dropdown">
                    <button type="button"
                            class="btn btn-sehat-filter"
                            data-sehat-filter-toggle
                            aria-expanded="false"
                            aria-controls="contractorsFilterPanel"
                            title="Filter">
                        <i class="bi bi-sliders"></i>
                        <span class="sehat-filter-badge" data-sehat-filter-badge @if($activeFilterCount < 1) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
                    </button>

                    <div class="sehat-filter-panel"
                         id="contractorsFilterPanel"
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
                                <label class="form-label" for="filter_company_id">Company</label>
                                <select id="filter_company_id"
                                        name="company_id"
                                        class="form-select js-select2"
                                        data-placeholder="Select company"
                                        data-allow-clear="true">
                                    <option value="">Select company</option>
                                    @foreach($companies as $c)
                                        <option value="{{ $c->id }}" @selected(request('company_id')==$c->id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_status">Status</label>
                                <select id="filter_status"
                                        name="status"
                                        class="form-select js-select2"
                                        data-placeholder="Select status"
                                        data-allow-clear="true">
                                    <option value="">Select status</option>
                                    <option value="active" @selected(request('status') === 'active')>Active</option>
                                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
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

            <button type="button"
                    class="btn btn-sehat-primary"
                    data-sehat-modal-open
                    data-sehat-modal="#sehatFormModal"
                    data-url="{{ route('tenant.contractors.create') }}"
                    data-title="Add Contractor">
                <i class="bi bi-plus-lg"></i> Add Contractor
            </button>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.contractors.index') }}"
         data-sehat-filter="#contractorsFilter"
         data-page="{{ $contractors->currentPage() }}">
        @include('tenant.contractors._table', ['contractors' => $contractors])
    </div>
</div>

{{-- Shared Bootstrap modal shell for Add / Edit --}}
<div class="modal fade" id="sehatFormModal" tabindex="-1" aria-labelledby="sehatFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sehatFormModalLabel" data-sehat-modal-title>Contractor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" data-sehat-modal-body></div>
        </div>
    </div>
</div>
@endsection
