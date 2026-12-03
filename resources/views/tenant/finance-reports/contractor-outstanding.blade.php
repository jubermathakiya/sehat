@extends('layouts.tenant')
@section('title', 'Contractor Outstanding')
@section('page_title', 'Contractor Outstanding')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Contractor Outstanding</h1>
            <p class="sehat-page-subtitle mb-0">Total due ₹{{ number_format($total, 2) }}</p>
        </div>
        <a href="{{ route('tenant.finance-reports.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
    <div id="sehat-list" data-sehat-list data-url="{{ route('tenant.finance-reports.contractor-outstanding') }}" data-page="{{ $rows->currentPage() }}">
        @include('tenant.finance-reports._contractor-outstanding_table', compact('rows'))
    </div>
</div>
@endsection
