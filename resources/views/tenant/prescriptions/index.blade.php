@extends('layouts.tenant')
@section('title','Prescriptions')
@section('page_title', 'Prescriptions')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Prescriptions</h1>
            <p class="sehat-page-subtitle mb-0">View and manage patient prescriptions</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="prescriptionsFilter">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search by no or patient" autocomplete="off">
                <button type="submit" class="btn btn-sehat-outline">Search</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.prescriptions.create') }}" class="btn btn-sehat-primary"><i class="bi bi-plus-lg"></i> New Prescription</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.prescriptions.index') }}"
         data-sehat-filter="#prescriptionsFilter"
         data-page="{{ $prescriptions->currentPage() }}">
        @include('tenant.prescriptions._table', ['prescriptions' => $prescriptions])
    </div>
</div>
@endsection
