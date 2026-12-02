<div class="table-responsive">
    <table class="table sehat-table sehat-table-ref mb-0">
        <thead>
            <tr>
                <th class="text-start">Patient</th>
                <th class="text-center">Charges</th>
                <th class="text-start">Company / Contractor / Address</th>
                <th class="text-center">Mobile</th>
                <th class="text-center">Payment status</th>
                <th class="text-center">Payment type</th>
                <th class="text-start">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($patients as $patient)
            @php
                $showFamilyChip = $patient->registrationMode() === 'contractor';
            @endphp
            <tr>
                <td class="text-start">
                    <a href="{{ route('tenant.patients.show', $patient) }}" class="sehat-link-strong">{{ $patient->name }}</a>
                    @if($showFamilyChip)
                        @if($patient->isFamilyHead())
                            <span class="sehat-chip sehat-chip-muted">Head</span>
                        @else
                            <span class="sehat-chip">{{ $patient->relationLabel() }}</span>
                        @endif
                    @endif
                </td>
                <td class="text-center">
                    @if($patient->charges !== null && $patient->charges !== '')
                        ₹{{ number_format((float) $patient->charges, 0) }}
                    @else
                        —
                    @endif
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
                    @if($patient->address)
                        <div class="text-muted small">{{ $patient->address }}</div>
                    @endif
                </td>
                <td class="text-center">{{ $patient->mobile ?: '—' }}</td>
                <td class="text-center">@include('partials.sehat-status-badge', ['status' => $patient->payment_status ?: ($patient->isLocal() ? 'paid' : 'unpaid')])</td>
                <td class="text-center">{{ $patient->paymentTypeLabel() ?: '—' }}</td>
                <td class="text-start">
                    <div class="sehat-row-actions">
                        <a href="{{ route('tenant.patients.show', $patient) }}" class="btn btn-sehat-icon btn-sehat-icon-muted" title="View">
                            <i class="bi bi-eye"></i>
                        </a>
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Edit"
                                data-sehat-modal-open
                                data-sehat-modal="#sehatFormModal"
                                data-url="{{ route('tenant.patients.edit', $patient) }}"
                                data-title="Edit Patient">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sehat-icon"
                                title="Delete"
                                data-sehat-delete="Delete this patient? This action cannot be undone."
                                data-url="{{ route('tenant.patients.destroy', $patient) }}"
                                data-method="DELETE">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @empty
            <tr class="sehat-empty-row"><td colspan="7" class="text-center text-muted">No patients found</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="sehat-pagination-wrap">{{ $patients->links() }}</div>
