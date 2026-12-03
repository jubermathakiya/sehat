<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Patient</th>
                <th class="text-start">Company / Contractor</th>
                <th class="text-center">Charges</th>
                <th class="text-center">Paid</th>
                <th class="text-center">Outstanding</th>
                <th class="text-center">Payment status</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $patient)
            <tr>
                <td class="text-start">
                    <a href="{{ route('tenant.patient-accounts.show', $patient) }}" class="sehat-link-strong">{{ $patient->name }}</a>
                    <div class="text-muted small">{{ $patient->patient_code }}</div>
                </td>
                <td class="text-start">
                    <div class="fw-semibold">
                        @if($patient->isLocal())
                            Local
                        @else
                            {{ $patient->company?->name ?: '—' }}
                        @endif
                    </div>
                    @unless($patient->isLocal())
                        <div class="text-muted small">
                            {{ $patient->contractor?->name ?: 'Company patient' }}
                        </div>
                    @endunless
                </td>
                <td class="text-center">₹{{ number_format((float) $patient->charges, 2) }}</td>
                <td class="text-center">₹{{ number_format((float) $patient->total_paid, 2) }}</td>
                <td class="text-center">₹{{ number_format((float) $patient->outstanding_balance, 2) }}</td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $patient->accountStatus()])</td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="6" class="text-center text-muted">No outstanding balances</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $rows->links() }}</div>
