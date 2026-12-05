<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Medicine</th>
                <th>Batch</th>
                <th>Type</th>
                <th>Qty</th>
                <th>Before</th>
                <th>After</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
        @forelse($transactions as $txn)
            <tr>
                <td>{{ optional($txn->created_at)->format('d-m-Y H:i') }}</td>
                <td class="fw-semibold">{{ $txn->medicine?->name ?: '—' }}</td>
                <td>{{ $txn->batch?->batch_number ?: '—' }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $txn->type])</td>
                <td class="{{ (int) $txn->quantity < 0 ? 'text-danger' : 'text-success' }}">
                    {{ (int) $txn->quantity > 0 ? '+'.$txn->quantity : $txn->quantity }}
                </td>
                <td>{{ $txn->quantity_before }}</td>
                <td>{{ $txn->quantity_after }}</td>
                <td class="small text-muted">{{ $txn->notes ?: '—' }}</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="8" class="text-center text-muted">No stock movements</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $transactions->links() }}</div>
