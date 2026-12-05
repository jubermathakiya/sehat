@extends('layouts.tenant')
@section('title', $payment->payment_number)
@section('page_title', 'Payment details')
@section('content')
<div class="sehat-list-toolbar mb-3">
    <div class="sehat-list-heading">
        <h1 class="page-title">{{ $payment->payment_number }}</h1>
        <p class="sehat-page-subtitle mb-0">{{ $payment->sourceTypeLabel() }} · {{ $payment->payment_date?->format('d-m-Y') }}</p>
    </div>
    <div class="sehat-list-controls">
        <a href="{{ route('tenant.payments.index') }}" class="btn btn-sehat-ghost">Back</a>
        <a href="{{ route('tenant.payments.create') }}" class="btn btn-sehat-primary">Record another</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="sehat-card">
            <h2 class="h5 mb-3">Receipt summary</h2>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Payer</span><strong>{{ $payment->displayPayer() }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Source</span><strong>{{ $payment->sourceTypeLabel() }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Clears month</span><strong>{{ $payment->coverageMonthLabel() ?: '—' }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Mode</span><strong>{{ $payment->paymentModeLabel() }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Reference</span><strong>{{ $payment->reference_number ?: '—' }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Amount</span><strong>₹{{ number_format((float) $payment->amount, 2) }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Allocated</span><strong>₹{{ number_format((float) $payment->allocated_amount, 2) }}</strong></div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Unallocated</span><strong>₹{{ number_format($payment->unallocatedAmount(), 2) }}</strong></div>
            <div class="d-flex justify-content-between align-items-center py-2"><span class="text-muted">Status</span>@include('partials.sehat-status-badge', ['status' => $payment->allocationStatus()])</div>
            @if($payment->notes)
                <p class="mt-3 mb-0 small text-muted">{{ $payment->notes }}</p>
            @endif
        </div>
    </div>
    <div class="col-lg-7">
        <div class="sehat-card sehat-list-panel">
            <div class="sehat-list-toolbar mb-2">
                <div class="sehat-list-heading">
                    <h2 class="page-title">Patient allocations</h2>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table sehat-table-ref mb-0">
                    <thead>
                        <tr>
                            <th class="text-start">Patient</th>
                            <th class="text-center">Amount</th>
                            <th class="text-start">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payment->allocations as $allocation)
                            <tr>
                                <td class="text-start">
                                    <a href="{{ route('tenant.patient-accounts.show', $allocation->patient_id) }}" class="sehat-link-strong">
                                        {{ $allocation->patient?->name ?? 'Patient #'.$allocation->patient_id }}
                                    </a>
                                </td>
                                <td class="text-center">₹{{ number_format((float) $allocation->amount, 2) }}</td>
                                <td class="text-start">{{ $allocation->notes ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">No patient allocations (general income).</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
