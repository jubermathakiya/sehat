@extends('layouts.tenant')
@section('title', 'Payment History')
@section('page_title', 'Payment History')
@section('content')
<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Payment History</h1>
            <p class="sehat-page-subtitle mb-0">Total ₹{{ number_format($total, 2) }} · {{ sehat_date($from) }} to {{ sehat_date($to) }}</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="reportFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                <select name="source_type" class="form-select js-select2" data-placeholder="All sources" data-allow-clear="true">
                    <option value="">All sources</option>
                    @foreach(\App\Models\Tenant\Payment::SOURCE_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(request('source_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @include('partials.sehat-daterange', ['from' => $from, 'to' => $to])
            </form>
            <a href="{{ route('tenant.finance-reports.index') }}" class="btn btn-sehat-ghost">Back</a>
        </div>
    </div>
    <div id="sehat-list" data-sehat-list data-url="{{ route('tenant.finance-reports.payments') }}" data-sehat-filter="#reportFilter" data-page="{{ $rows->currentPage() }}">
        @include('tenant.finance-reports._payments_table', compact('rows'))
    </div>
</div>
@endsection
