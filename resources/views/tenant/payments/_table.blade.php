<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Receipt</th>
                <th class="text-center">Date</th>
                <th class="text-center">Month</th>
                <th class="text-start">Payer / Source</th>
                <th class="text-center">Mode</th>
                <th class="text-center">Amount</th>
                <th class="text-center">Allocated</th>
                <th class="text-center">Status</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($payments as $payment)
            <tr>
                <td class="text-start">
                    <a href="{{ route('tenant.payments.show', $payment) }}" class="sehat-link-strong">{{ $payment->payment_number }}</a>
                </td>
                <td class="text-center">{{ $payment->payment_date?->format('d-m-Y') }}</td>
                <td class="text-center">{{ $payment->coverageMonthLabel() ?: '—' }}</td>
                <td class="text-start">
                    <div class="fw-semibold">{{ $payment->displayPayer() }}</div>
                    <div class="text-muted small">{{ $payment->sourceTypeLabel() }}</div>
                </td>
                <td class="text-center">{{ $payment->paymentModeLabel() }}</td>
                <td class="text-center">₹{{ number_format((float) $payment->amount, 2) }}</td>
                <td class="text-center">₹{{ number_format((float) $payment->allocated_amount, 2) }}</td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $payment->allocationStatus()])</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.payments.show', $payment) }}" class="btn btn-sehat-icon btn-sehat-icon-muted" title="View">
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="9" class="text-center text-muted">No payments found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $payments->links() }}</div>
