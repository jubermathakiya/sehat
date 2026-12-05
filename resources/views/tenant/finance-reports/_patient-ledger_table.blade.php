<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-center">Date</th>
                <th class="text-start">Patient</th>
                <th class="text-center">Type</th>
                <th class="text-start">Description</th>
                <th class="text-center">Debit</th>
                <th class="text-center">Credit</th>
                <th class="text-center">Balance</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $entry)
            <tr>
                <td class="text-center">{{ $entry->entry_date?->format('d-m-Y') }}</td>
                <td class="text-start">
                    @if($entry->patient)
                        <a href="{{ route('tenant.patient-accounts.show', $entry->patient_id) }}" class="sehat-link-strong">{{ $entry->patient->name }}</a>
                    @else
                        —
                    @endif
                </td>
                <td class="text-center">{{ $entry->entryTypeLabel() }}</td>
                <td class="text-start">{{ $entry->description ?: '—' }}</td>
                <td class="text-center">{{ (float) $entry->debit > 0 ? '₹'.number_format((float) $entry->debit, 2) : '—' }}</td>
                <td class="text-center">{{ (float) $entry->credit > 0 ? '₹'.number_format((float) $entry->credit, 2) : '—' }}</td>
                <td class="text-center">₹{{ number_format((float) $entry->balance_after, 2) }}</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No ledger entries found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $rows->links() }}</div>
