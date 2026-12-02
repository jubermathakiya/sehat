@extends('layouts.tenant')
@section('title','Medical History')
@section('page_title', 'Medical History')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Medical History</h1>
            <p class="sehat-page-subtitle mb-0">View and manage medical history records</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="medicalHistoriesFilter">
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search patient/diagnosis" autocomplete="off">
                <button type="submit" class="btn btn-sehat-outline">Search</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medical-histories.create') }}" class="btn btn-sehat-primary"><i class="bi bi-plus-lg"></i> Add Record</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medical-histories.index') }}"
         data-sehat-filter="#medicalHistoriesFilter"
         data-page="{{ $histories->currentPage() }}">
        @include('tenant.medical-histories._table', ['histories' => $histories])
    </div>
</div>
@endsection
