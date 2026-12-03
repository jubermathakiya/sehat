<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-center">Date</th>
                <th class="text-start">Expense #</th>
                <th class="text-start">Title / Payee</th>
                <th class="text-center">Category</th>
                <th class="text-center">Mode</th>
                <th class="text-center">Amount</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $expense)
            <tr>
                <td class="text-center">{{ $expense->expense_date?->format('d M Y') }}</td>
                <td class="text-start"><span class="sehat-link-strong">{{ $expense->expense_number }}</span></td>
                <td class="text-start">
                    <div class="fw-semibold">{{ $expense->title }}</div>
                    @if($expense->payee_name)
                        <div class="text-muted small">{{ $expense->payee_name }}</div>
                    @endif
                </td>
                <td class="text-center">{{ $expense->category?->name ?? '—' }}</td>
                <td class="text-center">{{ $expense->paymentModeLabel() }}</td>
                <td class="text-center">₹{{ number_format((float) $expense->amount, 2) }}</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No expenses found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $rows->links() }}</div>
