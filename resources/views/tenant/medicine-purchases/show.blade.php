@extends('layouts.tenant')
@section('title', $purchase->invoice_number ?: 'Purchase #'.$purchase->id)
@section('page_title', $purchase->invoice_number ?: 'Purchase #'.$purchase->id)
@section('content')
@php
    $docUrl = $purchase->document_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($purchase->document_path) : null;
    $isImage = $purchase->document_mime && str_starts_with($purchase->document_mime, 'image/');
@endphp

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <h1 class="page-title mb-1">{{ $purchase->invoice_number ?: 'Draft #'.$purchase->id }}</h1>
        <p class="text-muted mb-0">
            {{ $purchase->supplier?->name ?: 'No supplier' }}
            · {{ optional($purchase->invoice_date)->format('d-m-Y') ?: 'No date' }}
            · @include('partials.sehat-status-badge', ['status' => $purchase->status])
            · @include('partials.sehat-status-badge', ['status' => $purchase->payment_status ?: 'unpaid'])
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($purchase->isDraft())
            <a href="{{ route('tenant.medicine-purchases.review', $purchase) }}" class="btn btn-sehat-primary">
                <i class="bi bi-pencil-square"></i> Continue Review
            </a>
        @endif
        @if($purchase->supplier)
            <a href="{{ route('tenant.medicine-suppliers.show', $purchase->supplier) }}" class="btn btn-sehat-outline">Supplier</a>
        @endif
        <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
</div>

@if($purchase->totals_mismatch)
    <div class="alert sehat-alert sehat-alert-warning">
        <i class="bi bi-exclamation-triangle me-1"></i> This purchase was saved with a totals mismatch.
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="sehat-card mb-3">
            <h5 class="mb-3">Invoice details</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="text-muted small">Invoice number</div>
                    <div>{{ $purchase->invoice_number ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Invoice date</div>
                    <div>{{ optional($purchase->invoice_date)->format('d-m-Y') ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Type</div>
                    <div>{{ $purchase->invoice_type ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Customer</div>
                    <div>{{ $purchase->customer_name ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Payment terms</div>
                    <div>{{ $purchase->payment_terms ?: '—' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Created by</div>
                    <div>{{ trim(($purchase->creator->first_name ?? '').' '.($purchase->creator->last_name ?? '')) ?: '—' }}</div>
                </div>
                @if($purchase->confirmed_at)
                <div class="col-md-4">
                    <div class="text-muted small">Confirmed</div>
                    <div>{{ $purchase->confirmed_at->format('d-m-Y H:i') }}</div>
                </div>
                @endif
                @if($purchase->notes)
                <div class="col-12">
                    <div class="text-muted small">Notes</div>
                    <div>{{ $purchase->notes }}</div>
                </div>
                @endif
            </div>
        </div>

        <div class="sehat-card mb-3">
            <h5 class="mb-3">Items</h5>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Medicine</th>
                            <th>Batch</th>
                            <th>Expiry</th>
                            <th>Qty</th>
                            <th>Free</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchase->items as $item)
                            <tr>
                                <td>{{ $item->serial_number ?: $loop->iteration }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $item->medicine?->name ?: $item->medicine_name }}</div>
                                    <div class="small text-muted">
                                        @if($item->pack_size){{ $item->pack_size }} · @endif
                                        @if($item->hsn_code)HSN {{ $item->hsn_code }}@endif
                                    </div>
                                </td>
                                <td>{{ $item->batch_number ?: '—' }}</td>
                                <td>{{ optional($item->expiry_date)->format('m/Y') ?: '—' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ $item->free_quantity }}</td>
                                <td>₹{{ number_format((float) $item->purchase_rate, 2) }}</td>
                                <td>₹{{ number_format((float) $item->line_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="8" class="text-center text-muted">No items</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($purchase->payments->isNotEmpty())
        <div class="sehat-card mb-3">
            <h5 class="mb-3">Payments</h5>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Mode</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->payments as $payment)
                            <tr>
                                <td>{{ optional($payment->payment_date)->format('d-m-Y') }}</td>
                                <td>₹{{ number_format((float) $payment->amount, 2) }}</td>
                                <td>{{ str_replace('_', ' ', $payment->payment_mode) }}</td>
                                <td>{{ $payment->reference_number ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="sehat-card mb-3">
            <h5 class="mb-3">Totals</h5>
            <div class="d-flex justify-content-between py-1"><span class="text-muted">Subtotal</span><span>₹{{ number_format((float) $purchase->subtotal, 2) }}</span></div>
            <div class="d-flex justify-content-between py-1"><span class="text-muted">Discount</span><span>₹{{ number_format((float) $purchase->total_discount, 2) }}</span></div>
            <div class="d-flex justify-content-between py-1"><span class="text-muted">GST</span><span>₹{{ number_format((float) $purchase->gst_amount, 2) }}</span></div>
            <div class="d-flex justify-content-between py-1"><span class="text-muted">Round off</span><span>₹{{ number_format((float) $purchase->round_off, 2) }}</span></div>
            <hr>
            <div class="d-flex justify-content-between py-1 fw-semibold"><span>Grand total</span><span>₹{{ number_format((float) $purchase->grand_total, 2) }}</span></div>
            <div class="d-flex justify-content-between py-1"><span class="text-muted">Paid</span><span>₹{{ number_format((float) $purchase->paid_amount, 2) }}</span></div>
            <div class="d-flex justify-content-between py-1"><span class="text-muted">Outstanding</span><span>₹{{ number_format((float) $purchase->outstanding_amount, 2) }}</span></div>
        </div>

        @if($docUrl)
        <div class="sehat-card">
            <h5 class="mb-3">Document</h5>
            @if($isImage)
                <a href="{{ $docUrl }}" target="_blank" rel="noopener">
                    <img src="{{ $docUrl }}" alt="Bill" class="img-fluid rounded border">
                </a>
            @else
                <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="btn btn-sehat-outline btn-sm">
                    <i class="bi bi-file-earmark"></i> {{ $purchase->document_original_name ?: 'Open document' }}
                </a>
            @endif
        </div>
        @endif
    </div>
</div>
@endsection
