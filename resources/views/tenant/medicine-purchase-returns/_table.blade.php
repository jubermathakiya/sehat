<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Return No</th>
                <th>Date</th>
                <th>Supplier</th>
                <th>Invoice</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        @forelse($returns as $return)
            <tr>
                <td class="fw-semibold">{{ $return->return_number }}</td>
                <td>{{ optional($return->return_date)->format('d-m-Y') }}</td>
                <td>{{ $return->supplier?->name ?: '—' }}</td>
                <td>
                    @if($return->purchase)
                        <a href="{{ route('tenant.medicine-purchases.show', $return->purchase) }}" class="text-decoration-none">
                            {{ $return->purchase->invoice_number ?: '#'.$return->purchase->id }}
                        </a>
                    @else
                        —
                    @endif
                </td>
                <td>₹{{ number_format((float) $return->total_amount, 2) }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $return->status])</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No purchase returns</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $returns->links() }}</div>
