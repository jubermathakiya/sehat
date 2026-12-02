<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Monthly</th>
                <th>Yearly</th>
                <th>Trial</th>
                <th>Limits</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($plans as $plan)
            <tr>
                <td class="fw-semibold">{{ $plan->name }}</td>
                <td>₹{{ number_format($plan->monthly_price, 2) }}</td>
                <td>₹{{ number_format($plan->yearly_price, 2) }}</td>
                <td>{{ $plan->trial_days }}d</td>
                <td class="small text-muted">Dr {{ $plan->max_doctors }} · Staff {{ $plan->max_staff }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $plan->status])</td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Edit"
                                data-sehat-modal-open
                                data-sehat-modal="#sehatFormModal"
                                data-url="{{ route('superadmin.plans.edit', $plan) }}"
                                data-title="Edit Plan">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sehat-icon btn-sehat-icon-danger"
                                title="Delete"
                                data-sehat-delete="Delete this plan? This action cannot be undone."
                                data-url="{{ route('superadmin.plans.destroy', $plan) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No plans yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $plans->links() }}</div>
