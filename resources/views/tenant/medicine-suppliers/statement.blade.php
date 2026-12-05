@extends('layouts.tenant')
@section('title', $supplier->name.' — Statement')
@section('page_title', 'Supplier Statement')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">{{ $supplier->name }}</h1>
            <p class="sehat-page-subtitle mb-0">Account statement · Outstanding ₹{{ number_format((float) $supplier->outstanding_balance, 2) }}</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="statementFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                <input type="text" name="from" value="{{ $from ? sehat_date($from) : '' }}" class="form-control js-datepicker" placeholder="From" autocomplete="off">
                <input type="text" name="to" value="{{ $to ? sehat_date($to) : '' }}" class="form-control js-datepicker" placeholder="To" autocomplete="off">
                <button type="submit" class="btn btn-sehat-outline">Apply</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.medicine-suppliers.show', $supplier) }}" class="btn btn-sehat-ghost">Back</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.medicine-suppliers.statement', $supplier) }}"
         data-sehat-filter="#statementFilter"
         data-page="{{ $entries->currentPage() }}">
        @include('tenant.medicine-suppliers._statement_table', compact('entries'))
    </div>
</div>
@endsection
