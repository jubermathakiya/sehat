<div class="table-responsive">
    <table class="table sehat-table">
        <thead>
            <tr>
                <th>Medicine</th>
                <th>Batch</th>
                <th>Expiry</th>
                <th>Available</th>
                <th>Rate</th>
                <th>MRP</th>
                <th>Supplier</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        @forelse($batches as $batch)
            @php
                $expired = $batch->isExpired();
                $soon = ! $expired && $batch->expiresWithinDays(30);
            @endphp
            <tr class="{{ $expired ? 'table-danger' : ($soon ? 'table-warning' : '') }}">
                <td class="fw-semibold">{{ $batch->medicine?->name ?: '—' }}</td>
                <td>{{ $batch->batch_number ?: '—' }}</td>
                <td>
                    {{ optional($batch->expiry_date)->format('d M Y') ?: '—' }}
                    @if($expired)
                        <span class="badge text-bg-danger ms-1">Expired</span>
                    @elseif($soon)
                        <span class="badge text-bg-warning ms-1">Soon</span>
                    @endif
                </td>
                <td>{{ $batch->quantity_available }}</td>
                <td>₹{{ number_format((float) $batch->purchase_rate, 2) }}</td>
                <td>₹{{ number_format((float) $batch->mrp, 2) }}</td>
                <td>{{ $batch->supplier?->name ?: '—' }}</td>
                <td>@include('partials.sehat-status-badge', ['status' => $batch->status])</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="8" class="text-center text-muted">No batches found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $batches->links() }}</div>
