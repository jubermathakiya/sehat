<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Expense #</th>
                <th class="text-center">Date</th>
                <th class="text-start">Title / Payee</th>
                <th class="text-center">Category</th>
                <th class="text-center">Mode</th>
                <th class="text-center">Amount</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($expenses as $expense)
            <tr>
                <td class="text-start">
                    <span class="sehat-link-strong">{{ $expense->expense_number }}</span>
                </td>
                <td class="text-center">{{ $expense->expense_date?->format('d M Y') }}</td>
                <td class="text-start">
                    <div class="fw-semibold">{{ $expense->title }}</div>
                    @if($expense->payee_name)
                        <div class="text-muted small">{{ $expense->payee_name }}</div>
                    @endif
                </td>
                <td class="text-center">{{ $expense->category?->name ?? '—' }}</td>
                <td class="text-center">{{ $expense->paymentModeLabel() }}</td>
                <td class="text-center">₹{{ number_format((float) $expense->amount, 2) }}</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Edit"
                                data-sehat-modal-open
                                data-sehat-modal="#sehatFormModal"
                                data-url="{{ route('tenant.expenses.edit', $expense) }}"
                                data-title="Edit Expense">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Delete"
                                data-sehat-delete="Delete this expense?"
                                data-url="{{ route('tenant.expenses.destroy', $expense) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No expenses found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $expenses->links() }}</div>
