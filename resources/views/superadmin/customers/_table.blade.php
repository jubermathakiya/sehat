<div class="table-responsive">
    <table class="table sehat-table align-middle">
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Clinic</th>
                <th>Doctor</th>
                <th>Plan</th>
                <th>Expiry</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($customers as $customer)
            <tr>
                <td><code>{{ $customer->tenant_code }}</code></td>
                <td>{{ $customer->clinic_name }}</td>
                <td>{{ $customer->doctor_name }}</td>
                <td>{{ $customer->plan?->name ?? '—' }}</td>
                <td>{{ optional($customer->subscription_expiry_date)->format('d-m-Y') }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $customer->account_status])</td>
                <td class="text-end">
                    <div class="sehat-row-actions">
                        <a href="{{ route('superadmin.customers.show', $customer) }}" class="btn btn-sehat-icon btn-sehat-icon-muted" title="View"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('superadmin.customers.edit', $customer) }}" class="btn btn-sehat-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button type="button"
                                class="btn btn-sehat-icon btn-sehat-icon-danger"
                                title="Archive"
                                data-sehat-delete="Archive this customer? The tenant database will be retained."
                                data-url="{{ route('superadmin.customers.destroy', $customer) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No customers yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $customers->links() }}</div>
