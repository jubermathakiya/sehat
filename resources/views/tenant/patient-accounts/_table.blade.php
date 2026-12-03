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
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($accounts as $patient)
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
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.patient-accounts.show', $patient) }}" class="btn btn-sehat-icon btn-sehat-icon-muted" title="Ledger">
                            <i class="bi bi-journal-text"></i>
                        </a>
                        @if((float) $patient->outstanding_balance > 0)
                            <a href="{{ route('tenant.payments.create', ['source_type' => 'patient', 'patient_id' => $patient->id]) }}" class="btn btn-sehat-icon" title="Receive payment">
                                <i class="bi bi-wallet2"></i>
                            </a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No patient accounts found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $accounts->links() }}</div>
