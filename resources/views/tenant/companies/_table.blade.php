<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Name</th>
                <th class="text-center">Address</th>
                <th class="text-center">Contractors</th>
                <th class="text-center">Status</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($companies as $company)
            <tr>
                <td class="text-start">{{ $company->name }}</td>
                <td class="text-center">{{ $company->address ?: '—' }}</td>
                <td class="text-center">
                    @if($company->contractors_count > 0)
                        <a href="{{ route('tenant.contractors.index', ['company_id' => $company->id]) }}">{{ $company->contractors_count }}</a>
                    @else
                        0
                    @endif
                </td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $company->status])</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Edit"
                                data-sehat-modal-open
                                data-sehat-modal="#sehatFormModal"
                                data-url="{{ route('tenant.companies.edit', $company) }}"
                                data-title="Edit Company">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        @if($company->contractors_count > 0)
                            <button type="button" class="btn btn-sehat-icon" disabled title="Cannot delete: contractors are associated">
                                <i class="bi bi-trash"></i>
                            </button>
                        @else
                            <button type="button"
                                    class="btn btn-sehat-icon"
                                    title="Delete"
                                    data-sehat-delete="Delete this company? This action cannot be undone."
                                    data-url="{{ route('tenant.companies.destroy', $company) }}"
                                    data-method="DELETE">
                                <i class="bi bi-trash"></i>
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="5" class="text-center text-muted">No companies found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $companies->links() }}</div>
