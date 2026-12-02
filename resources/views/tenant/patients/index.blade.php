@extends('layouts.tenant')
@section('title','Patients')
@section('page_title', 'Patients')
@section('content')
@php
    $activeFilterCount = collect(['company_id', 'contractor_id', 'patient_type', 'registration_mode', 'payment_status', 'payment_type'])
        ->filter(fn ($key) => filled(request($key)))
        ->count();
@endphp

{{-- Add Patient — always visible, separate from list --}}
<div class="sehat-card mb-3">
    <div class="sehat-page-header mb-2">
        <div>
            <h1 class="page-title">Add Patient</h1>
            <p class="sehat-page-subtitle mb-0">Local patients are individual records. Family hierarchy is only used for company + contractor patients.</p>
        </div>
    </div>

    <form method="POST"
          action="{{ route('tenant.patients.store') }}"
          id="patientCreateForm"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-list="#sehat-list"
          data-sehat-reset-on-success="1"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.patients._form', [
            'patient' => null,
            'companies' => $companies,
            'contractors' => $formContractors ?? collect(),
            'parent' => null,
            'parents' => $parents ?? collect(),
        ])
        <div class="sehat-form-actions mt-3 mb-0">
            <button type="button" class="btn btn-sehat-ghost" data-sehat-form-reset="#patientCreateForm">Clear</button>
            <button type="submit" class="btn btn-sehat-primary">Save Patient</button>
        </div>
    </form>
</div>

{{-- Common patient listing --}}
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h2 class="page-title">Patients</h2>
            <p class="sehat-page-subtitle mb-0">Search, filter and manage patient records</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="patientsFilter" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search name/mobile" autocomplete="off">

                <div class="sehat-filter-dropdown">
                    <button type="button"
                            class="btn btn-sehat-filter"
                            data-sehat-filter-toggle
                            aria-expanded="false"
                            aria-controls="patientsFilterPanel"
                            title="Filter">
                        <i class="bi bi-sliders"></i>
                        <span class="sehat-filter-badge" data-sehat-filter-badge @if($activeFilterCount < 1) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
                    </button>

                    <div class="sehat-filter-panel"
                         id="patientsFilterPanel"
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
                                <label class="form-label" for="filter_registration_mode">Registration</label>
                                <select id="filter_registration_mode" name="registration_mode" class="form-select js-select2" data-placeholder="All registrations" data-allow-clear="true">
                                    <option value="">All registrations</option>
                                    <option value="local" @selected(request('registration_mode') === 'local')>Local patient</option>
                                    <option value="direct" @selected(request('registration_mode') === 'direct')>Company patient</option>
                                    <option value="contractor" @selected(request('registration_mode') === 'contractor')>Company + contractor</option>
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_company_id">Company</label>
                                <select id="filter_company_id" name="company_id" class="form-select js-select2" data-placeholder="Select company" data-allow-clear="true">
                                    <option value="">Select company</option>
                                    @foreach($companies as $c)
                                        <option value="{{ $c->id }}" @selected(request('company_id')==$c->id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_contractor_id">Contractor</label>
                                <select id="filter_contractor_id" name="contractor_id" class="form-select js-select2" data-placeholder="Select contractor" data-allow-clear="true">
                                    <option value="">Select contractor</option>
                                    @foreach($contractors as $c)
                                        <option value="{{ $c->id }}" @selected(request('contractor_id')==$c->id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_payment_status">Payment status</label>
                                <select id="filter_payment_status" name="payment_status" class="form-select js-select2" data-placeholder="All payment statuses" data-allow-clear="true">
                                    <option value="">All payment statuses</option>
                                    <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                                    <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_payment_type">Payment type</label>
                                <select id="filter_payment_type" name="payment_type" class="form-select js-select2" data-placeholder="All payment types" data-allow-clear="true">
                                    <option value="">All payment types</option>
                                    <option value="cash" @selected(request('payment_type') === 'cash')>Cash</option>
                                    <option value="online" @selected(request('payment_type') === 'online')>Online</option>
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_patient_type">Patient type</label>
                                <select id="filter_patient_type" name="patient_type" class="form-select js-select2" data-placeholder="All types" data-allow-clear="true">
                                    <option value="">All types</option>
                                    <option value="parent" @selected(request('patient_type') === 'parent')>Head of family</option>
                                    <option value="member" @selected(request('patient_type') === 'member')>Family member</option>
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
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.patients.index') }}"
         data-sehat-filter="#patientsFilter"
         data-page="{{ $patients->currentPage() }}">
        @include('tenant.patients._table', ['patients' => $patients])
    </div>
</div>

<div class="modal fade" id="sehatFormModal" tabindex="-1" aria-labelledby="sehatFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sehatFormModalLabel" data-sehat-modal-title>Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" data-sehat-modal-body></div>
        </div>
    </div>
</div>
@endsection
