@extends('layouts.tenant')
@section('title', 'Patient Outstanding')
@section('page_title', 'Patient Outstanding')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Patient Outstanding</h1>
            <p class="sehat-page-subtitle mb-0">Total due ₹{{ number_format($total, 2) }}</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="reportFilter" role="search">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search patients" autocomplete="off">
            </form>
            <a href="{{ route('tenant.finance-reports.index') }}" class="btn btn-sehat-ghost">Back</a>
        </div>
    </div>
    <div id="sehat-list" data-sehat-list data-url="{{ route('tenant.finance-reports.patient-outstanding') }}" data-sehat-filter="#reportFilter" data-page="{{ $rows->currentPage() }}">
        @include('tenant.finance-reports._patient-outstanding_table', compact('rows'))
    </div>
</div>
@endsection
