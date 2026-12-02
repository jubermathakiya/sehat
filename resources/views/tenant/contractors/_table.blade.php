<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Code</th>
                <th class="text-center">Name</th>
                <th class="text-center">Mobile</th>
                <th class="text-center">Companies</th>
                <th class="text-center">Status</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($contractors as $contractor)
            <tr>
                <td class="text-start"><code>{{ $contractor->contractor_code }}</code></td>
                <td class="text-center">{{ $contractor->name }}</td>
                <td class="text-center">{{ $contractor->mobile }}</td>
                <td class="text-center">{{ $contractor->companies->pluck('name')->join(', ') ?: '—' }}</td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $contractor->status])</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Edit"
                                data-sehat-modal-open
                                data-sehat-modal="#sehatFormModal"
                                data-url="{{ route('tenant.contractors.edit', $contractor) }}"
                                data-title="Edit Contractor">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Delete"
                                data-sehat-delete="Delete this contractor? This action cannot be undone."
                                data-url="{{ route('tenant.contractors.destroy', $contractor) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No contractors found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $contractors->links() }}</div>
