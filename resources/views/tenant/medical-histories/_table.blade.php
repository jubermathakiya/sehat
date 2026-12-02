<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Patient</th>
                <th>Diagnosis</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($histories as $history)
            <tr>
                <td>{{ $history->visit_date->format('d M Y') }}</td>
                <td>{{ $history->patient?->name }}</td>
                <td>{{ $history->diagnosis ?: '—' }}</td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.medical-histories.edit', $history) }}" class="btn btn-sehat-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button type="button"
                                class="btn btn-sehat-icon btn-sehat-icon-danger"
                                title="Delete"
                                data-sehat-delete="Delete this medical history record? This action cannot be undone."
                                data-url="{{ route('tenant.medical-histories.destroy', $history) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="4" class="text-center text-muted">No records</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $histories->links() }}</div>
