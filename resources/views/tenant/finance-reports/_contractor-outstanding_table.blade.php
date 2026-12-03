<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Contractor</th>
                <th class="text-center">Patients</th>
                <th class="text-center">Charges</th>
                <th class="text-center">Paid</th>
                <th class="text-center">Outstanding</th>
                <th class="text-center">Payment status</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            @php
                $status = (float) $row->outstanding <= 0
                    ? 'paid'
                    : ((float) $row->total_paid > 0 ? 'partial' : 'unpaid');
            @endphp
            <tr>
                <td class="text-start">
                    <span class="sehat-link-strong">{{ $row->name }}</span>
                    <div class="text-muted small">{{ $row->contractor_code }}</div>
                </td>
                <td class="text-center">{{ $row->patient_count }}</td>
                <td class="text-center">₹{{ number_format((float) $row->total_charges, 2) }}</td>
                <td class="text-center">₹{{ number_format((float) $row->total_paid, 2) }}</td>
                <td class="text-center">₹{{ number_format((float) $row->outstanding, 2) }}</td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $status])</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.payments.create', ['source_type' => 'contractor', 'contractor_id' => $row->id]) }}"
                           class="btn btn-sehat-icon"
                           title="Receive payment">
                            <i class="bi bi-wallet2"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No contractor outstanding</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $rows->links() }}</div>
