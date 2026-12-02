<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Manufacturer</th>
                <th>Stock</th>
                <th>Price</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($medicines as $medicine)
            <tr>
                <td>{{ $medicine->name }}</td>
                <td>{{ $medicine->category?->name ?: '—' }}</td>
                <td>{{ $medicine->manufacturer }}</td>
                <td>{{ $medicine->stock }}</td>
                <td>₹{{ number_format($medicine->price, 2) }}</td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.medicines.edit', $medicine) }}" class="btn btn-sehat-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button type="button"
                                class="btn btn-sehat-icon btn-sehat-icon-danger"
                                title="Delete"
                                data-sehat-delete="Delete this medicine? This action cannot be undone."
                                data-url="{{ route('tenant.medicines.destroy', $medicine) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No medicines</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $medicines->links() }}</div>
