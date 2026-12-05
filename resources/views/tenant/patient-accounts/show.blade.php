@extends('layouts.tenant')
@section('title', $patient->name.' — Account')
@section('page_title', 'Patient account')
@section('content')
<div class="sehat-list-toolbar mb-3">
    <div class="sehat-list-heading">
        <h1 class="page-title">{{ $patient->name }}</h1>
        <p class="sehat-page-subtitle mb-0">
            {{ $patient->patient_code }}
            · Outstanding ₹{{ number_format((float) $patient->outstanding_balance, 2) }}
        </p>
    </div>
    <div class="sehat-list-controls">
        <a href="{{ route('tenant.patients.show', $patient) }}" class="btn btn-sehat-ghost">Patient profile</a>
        <a href="{{ route('tenant.patient-accounts.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
</div>

<div class="sehat-stat-grid mb-4">
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Charges</div>
        <div class="sehat-stat-value">₹{{ number_format((float) $patient->charges, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Paid</div>
        <div class="sehat-stat-value">₹{{ number_format((float) $patient->total_paid, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Outstanding</div>
        <div class="sehat-stat-value">₹{{ number_format((float) $patient->outstanding_balance, 2) }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-label">Payment status</div>
        <div class="mt-2">@include('partials.sehat-status-badge', ['status' => $patient->accountStatus()])</div>
    </div>
</div>

<div class="row g-4 mb-4">
    @if((float) $patient->outstanding_balance > 0)
    <div class="col-lg-6">
        <div class="sehat-card">
            <h2 class="h5 mb-3">Receive payment</h2>
            <form method="POST"
                  action="{{ route('tenant.patient-accounts.payments.store', $patient) }}"
                  data-sehat-ajax
                  data-sehat-validate
                  data-sehat-redirect="{{ route('tenant.patient-accounts.show', $patient) }}"
                  data-loading-text="Saving…">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="text" name="payment_date" class="form-control js-datepicker" value="{{ sehat_date_input() }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="1" min="1" name="amount" class="form-control js-amount" data-sehat-amount value="{{ (int) $patient->outstanding_balance }}" data-sehat-required placeholder="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mode <span class="text-danger">*</span></label>
                        <select name="payment_mode" class="form-select js-select2" data-sehat-required data-placeholder="Mode" data-allow-clear="false">
                            @foreach(\App\Models\Tenant\Payment::PAYMENT_MODES as $value => $label)
                                <option value="{{ $value }}" @selected($value === 'cash')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference</label>
                        <input name="reference_number" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <input name="notes" class="form-control">
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-sehat-primary">Save payment</button>
                </div>
            </form>
        </div>
    </div>
    @endif
    <div class="col-lg-6">
        <div class="sehat-card">
            <h2 class="h5 mb-3">Credit / debit adjustment</h2>
            <form method="POST"
                  action="{{ route('tenant.patient-accounts.adjustments.store', $patient) }}"
                  data-sehat-ajax
                  data-sehat-validate
                  data-sehat-redirect="{{ route('tenant.patient-accounts.show', $patient) }}"
                  data-loading-text="Saving…">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="text" name="entry_date" class="form-control js-datepicker" value="{{ sehat_date_input() }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="direction" class="form-select js-select2" data-sehat-required data-placeholder="Type" data-allow-clear="false">
                            <option value="debit">Debit (increase due)</option>
                            <option value="credit">Credit (reduce due)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="1" min="1" name="amount" class="form-control js-amount" data-sehat-amount data-sehat-required placeholder="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Description</label>
                        <input name="description" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-sehat-primary">Save adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h2 class="page-title">Ledger</h2>
            <p class="sehat-page-subtitle mb-0">Debit increases receivable · Credit reduces it</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="ledgerFilter" data-sehat-daterange data-from="[name=from]" data-to="[name=to]">
                @include('partials.sehat-daterange', ['from' => $from, 'to' => $to])
                <button type="submit" class="btn btn-sehat-outline">Apply</button>
            </form>
        </div>
    </div>
    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.patient-accounts.show', $patient) }}"
         data-sehat-filter="#ledgerFilter"
         data-page="{{ $entries->currentPage() }}">
        @include('tenant.patient-accounts._ledger_table', compact('entries', 'patient'))
    </div>
</div>
@endsection
