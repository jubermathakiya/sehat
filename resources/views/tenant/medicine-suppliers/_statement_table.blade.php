<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Credit</th>
                <th class="text-end">Balance</th>
            </tr>
        </thead>
        <tbody>
        @forelse($entries as $entry)
            <tr>
                <td>{{ optional($entry->entry_date)->format('d M Y') }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $entry->entry_type])</td>
                <td>{{ $entry->description ?: '—' }}</td>
                <td class="text-end">{{ (float) $entry->debit > 0 ? '₹'.number_format((float) $entry->debit, 2) : '—' }}</td>
                <td class="text-end">{{ (float) $entry->credit > 0 ? '₹'.number_format((float) $entry->credit, 2) : '—' }}</td>
                <td class="text-end fw-semibold">₹{{ number_format((float) $entry->balance_after, 2) }}</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No ledger entries in this period</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $entries->links() }}</div>
