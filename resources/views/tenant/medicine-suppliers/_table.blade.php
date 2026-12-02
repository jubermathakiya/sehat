<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Contact</th>
                <th>GST</th>
                <th>Outstanding</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($suppliers as $supplier)
            <tr>
                <td>
                    <a href="{{ route('tenant.medicine-suppliers.show', $supplier) }}" class="fw-semibold text-decoration-none">{{ $supplier->name }}</a>
                    @if($supplier->contact_person)
                        <div class="small text-muted">{{ $supplier->contact_person }}</div>
                    @endif
                </td>
                <td>
                    <div>{{ $supplier->mobile ?: '—' }}</div>
                    <div class="small text-muted">{{ $supplier->email ?: '' }}</div>
                </td>
                <td>{{ $supplier->gst_number ?: '—' }}</td>
                <td>₹{{ number_format((float) $supplier->outstanding_balance, 2) }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $supplier->status])</td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.medicine-suppliers.show', $supplier) }}" class="btn btn-sehat-icon" title="View"><i class="bi bi-eye"></i></a>
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Edit"
                                data-sehat-modal-open
                                data-sehat-modal="#sehatFormModal"
                                data-url="{{ route('tenant.medicine-suppliers.edit', $supplier) }}"
                                data-title="Edit Supplier">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sehat-icon btn-sehat-icon-danger"
                                title="Delete"
                                data-sehat-delete="Delete this supplier? This action cannot be undone."
                                data-url="{{ route('tenant.medicine-suppliers.destroy', $supplier) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No suppliers</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $suppliers->links() }}</div>
