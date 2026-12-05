<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Patient</th>
                <th>Date</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($prescriptions as $prescription)
            <tr>
                <td><code>{{ $prescription->prescription_no }}</code></td>
                <td>{{ $prescription->patient?->name }}</td>
                <td>{{ $prescription->prescribed_date->format('d-m-Y') }}</td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.prescriptions.show', $prescription) }}" class="btn btn-sehat-icon btn-sehat-icon-muted" title="View"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('tenant.prescriptions.pdf', $prescription) }}" class="btn btn-sehat-icon" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="4" class="text-center text-muted">No prescriptions</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $prescriptions->links() }}</div>
