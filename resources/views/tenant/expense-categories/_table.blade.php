<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Name</th>
                <th class="text-center">Expenses</th>
                <th class="text-center">Status</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($categories as $category)
            <tr>
                <td class="text-start">{{ $category->name }}</td>
                <td class="text-center">{{ $category->expenses_count }}</td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $category->status])</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        @if($category->expenses_count > 0)
                            <button type="button" class="btn btn-sehat-icon" disabled title="Cannot delete: expenses exist">
                                <i class="bi bi-trash"></i>
                            </button>
                        @else
                            <button type="button"
                                    class="btn btn-sehat-icon"
                                    title="Delete"
                                    data-sehat-delete="Delete this category?"
                                    data-url="{{ route('tenant.expense-categories.destroy', $category) }}"
                                    data-method="DELETE">
                                <i class="bi bi-trash"></i>
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="4" class="text-center text-muted">No categories found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $categories->links() }}</div>
