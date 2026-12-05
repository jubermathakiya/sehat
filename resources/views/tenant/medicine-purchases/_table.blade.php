<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Supplier</th>
                <th>Grand Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($purchases as $purchase)
            <tr>
                <td>
                    <a href="{{ route('tenant.medicine-purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">
                        {{ $purchase->invoice_number ?: 'Draft #'.$purchase->id }}
                    </a>
                </td>
                <td>{{ optional($purchase->invoice_date)->format('d-m-Y') ?: '—' }}</td>
                <td>{{ $purchase->supplier?->name ?: '—' }}</td>
                <td>₹{{ number_format((float) $purchase->grand_total, 2) }}</td>
                <td>
                    @include('partials.sehat-status-badge', ['status' => $purchase->payment_status ?: 'unpaid'])
                </td>
                <td>
                    @include('partials.sehat-status-badge', ['status' => $purchase->status])
                    @if($purchase->totals_mismatch)
                        <span class="badge text-bg-warning ms-1" title="Totals mismatch">!</span>
                    @endif
                </td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        @if($purchase->isDraft())
                            <a href="{{ route('tenant.medicine-purchases.review', $purchase) }}" class="btn btn-sehat-icon" title="Review"><i class="bi bi-pencil-square"></i></a>
                            <button type="button"
                                    class="btn btn-sehat-icon btn-sehat-icon-danger"
                                    title="Delete draft"
                                    data-sehat-delete="Delete this draft purchase? This cannot be undone."
                                    data-url="{{ route('tenant.medicine-purchases.destroy', $purchase) }}"
                                    data-method="DELETE">
                                <i class="bi bi-trash"></i>
                            </button>
                        @else
                            <a href="{{ route('tenant.medicine-purchases.show', $purchase) }}" class="btn btn-sehat-icon" title="View"><i class="bi bi-eye"></i></a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No purchases found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $purchases->links() }}</div>
