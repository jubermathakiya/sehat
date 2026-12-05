@php
    $summary = $summary ?? [];
    $patients = $patients ?? collect();
    $families = $families ?? collect();
@endphp

<script>
(function () {
  var el = document.querySelector('[data-report-month-label]');
  if (el) el.textContent = @json($month_label ?? '');
})();
</script>

<div class="mb-3">
    @if(!empty($company_id) || !empty($contractor_id) || !empty($payment))
        <div class="sehat-report-filter-meta mb-3">
            @if(!empty($company_id) && !empty($company))
                <span class="sehat-report-filter-chip">
                    <i class="bi bi-building"></i>
                    <span class="sehat-report-filter-chip-label">Company</span>
                    <strong>{{ $company->name }}</strong>
                </span>
            @endif
            @if(!empty($contractor_id) && !empty($contractor))
                <span class="sehat-report-filter-chip">
                    <i class="bi bi-person-badge"></i>
                    <span class="sehat-report-filter-chip-label">Contractor</span>
                    <strong>{{ $contractor->name }}</strong>
                </span>
            @endif
            @if(!empty($payment))
                <span class="sehat-report-filter-chip">
                    <i class="bi bi-{{ $payment === 'received' ? 'check-circle' : 'hourglass-split' }}"></i>
                    <span class="sehat-report-filter-chip-label">Payment</span>
                    <strong>{{ $payment === 'received' ? 'Received' : 'Due' }}</strong>
                </span>
            @endif
        </div>
    @endif
    <div class="sehat-stat-grid">
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-people"></i></div>
            <div class="sehat-stat-label">Total patients</div>
            <div class="sehat-stat-value">{{ $summary['patients'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-currency-rupee"></i></div>
            <div class="sehat-stat-label">Total amount</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($summary['total_charges'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-check-circle"></i></div>
            <div class="sehat-stat-label">Received amount</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($summary['total_received'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon danger"><i class="bi bi-exclamation-circle"></i></div>
            <div class="sehat-stat-label">Current month pending</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($summary['current_month_pending'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon danger"><i class="bi bi-hourglass-split"></i></div>
            <div class="sehat-stat-label">Due amount (till now)</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($summary['total_pending'] ?? 0), 2) }}</div>
        </div>
    </div>
</div>

<div class="sehat-card mb-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="h5 mb-0">Patient-wise details</h2>
        <span class="text-muted small">{{ $patients->count() }} record(s)</span>
    </div>
    <div class="table-responsive">
        <table class="table sehat-table sehat-table-ref mb-0">
            <thead>
                <tr>
                    <th class="text-start">Patient</th>
                    <th class="text-start">Company / Contractor / Address</th>
                    <th class="text-center">Mobile</th>
                    <th class="text-center">Payment status</th>
                    <th class="text-center">Payment type</th>
                    <th class="text-center">Charges</th>
                    <th class="text-center">Received</th>
                    <th class="text-center">Due</th>
                </tr>
            </thead>
            <tbody>
            @forelse($patients as $patient)
                @php
                    $charges = (float) ($patient->charges ?? 0);
                    $isPaid = ($patient->payment_status ?? '') === 'paid';
                    $received = $isPaid ? $charges : 0;
                    $pending = $isPaid ? 0 : $charges;
                @endphp
                <tr>
                    <td class="text-start">
                        <a href="{{ route('tenant.patients.show', $patient) }}" class="sehat-link-strong">{{ $patient->name }}</a>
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
                    <td class="text-center">
                        @if($patient->charges !== null && $patient->charges !== '')
                            ₹{{ number_format($charges, 0) }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-center">₹{{ number_format($received, 0) }}</td>
                    <td class="text-center {{ $pending > 0 ? 'text-danger fw-semibold' : '' }}">₹{{ number_format($pending, 0) }}</td>
                </tr>
            @empty
                <tr class="sehat-empty-row">
                    <td colspan="8" class="text-center text-muted">No patients found for the selected filters.</td>
                </tr>
            @endforelse
            </tbody>
            @if($patients->isNotEmpty())
                <tfoot>
                    <tr class="fw-semibold">
                        <td class="text-start">Totals</td>
                        <td colspan="4"></td>
                        <td class="text-center">₹{{ number_format((float) ($summary['total_charges'] ?? 0), 0) }}</td>
                        <td class="text-center">₹{{ number_format((float) ($summary['total_received'] ?? 0), 0) }}</td>
                        <td class="text-center text-danger">₹{{ number_format((float) ($summary['current_month_pending'] ?? 0), 0) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="sehat-card">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="h5 mb-0">Family-wise report</h2>
        <span class="text-muted small">{{ $families->count() }} family group(s)</span>
    </div>

    @forelse($families as $family)
        <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <div class="fw-semibold">{{ $family['head']->name }}</div>
                    <div class="text-muted small">
                        Head of Family
                        @if($family['head']->company)
                            · {{ $family['head']->company->name }}
                        @endif
                        @if($family['head']->contractor)
                            · {{ $family['head']->contractor->name }}
                        @elseif(!$family['head']->isLocal())
                            · Direct
                        @endif
                    </div>
                </div>
                <div class="text-end small">
                    <div>Family total: <strong>₹{{ number_format((float) $family['total_charges'], 2) }}</strong></div>
                    <div class="text-muted">Received ₹{{ number_format((float) $family['total_received'], 2) }} · Due ₹{{ number_format((float) $family['total_pending'], 2) }}</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table sehat-table-ref mb-0">
                    <thead>
                        <tr>
                            <th class="text-start">Patient</th>
                            <th class="text-center">Payment status</th>
                            <th class="text-center">Payment type</th>
                            <th class="text-center">Charges</th>
                            <th class="text-center">Received</th>
                            <th class="text-center">Due</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($family['members'] as $member)
                        @php
                            $charges = (float) ($member->charges ?? 0);
                            $isPaid = ($member->payment_status ?? '') === 'paid';
                            $received = $isPaid ? $charges : 0;
                            $pending = $isPaid ? 0 : $charges;
                        @endphp
                        <tr>
                            <td class="text-start">
                                <a href="{{ route('tenant.patients.show', $member) }}" class="sehat-link-strong">{{ $member->name }}</a>
                                @if($member->isFamilyHead())
                                    <span class="sehat-chip sehat-chip-muted">Head</span>
                                @else
                                    <span class="sehat-chip">{{ $member->relationLabel() }}</span>
                                @endif
                            </td>
                            <td class="text-center">@include('partials.sehat-status-badge', ['status' => $member->payment_status ?: 'unpaid'])</td>
                            <td class="text-center">{{ $member->paymentTypeLabel() ?: '—' }}</td>
                            <td class="text-center">₹{{ number_format($charges, 0) }}</td>
                            <td class="text-center">₹{{ number_format($received, 0) }}</td>
                            <td class="text-center {{ $pending > 0 ? 'text-danger fw-semibold' : '' }}">₹{{ number_format($pending, 0) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <p class="text-muted mb-0">No family groups for the selected filters.</p>
    @endforelse
</div>
