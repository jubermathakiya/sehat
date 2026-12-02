@php
    $summary = $summary ?? [];
    $patients = $patients ?? collect();
    $families = $families ?? collect();
@endphp

<div class="mb-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <h2 class="h5 mb-0">{{ $month_label ?? '' }}@if(!empty($financial_year_label)) · FY {{ $financial_year_label }}@endif summary</h2>
        <div class="text-muted small">
            @if(!empty($company)) Company: {{ $company->name }} @endif
            @if(!empty($contractor)) · Contractor: {{ $contractor->name }} @endif
        </div>
    </div>
    <div class="sehat-stat-grid">
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-people"></i></div>
            <div class="sehat-stat-label">Total patients</div>
            <div class="sehat-stat-value">{{ $summary['patients'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon navy"><i class="bi bi-house-heart"></i></div>
            <div class="sehat-stat-label">Total families</div>
            <div class="sehat-stat-value">{{ $summary['families'] ?? 0 }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-currency-rupee"></i></div>
            <div class="sehat-stat-label">Total charges</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($summary['total_charges'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon teal"><i class="bi bi-check-circle"></i></div>
            <div class="sehat-stat-label">Received amount</div>
            <div class="sehat-stat-value">₹{{ number_format((float) ($summary['total_received'] ?? 0), 2) }}</div>
        </div>
        <div class="sehat-stat-card">
            <div class="sehat-stat-icon orange"><i class="bi bi-hourglass-split"></i></div>
            <div class="sehat-stat-label">Pending amount</div>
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
        <table class="table sehat-table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Company</th>
                    <th>Contractor</th>
                    <th>Mobile</th>
                    <th>Relation</th>
                    <th class="text-end">Charges</th>
                    <th>Payment status</th>
                    <th>Payment type</th>
                    <th class="text-end">Received</th>
                    <th class="text-end">Pending</th>
                </tr>
            </thead>
            <tbody>
            @forelse($patients as $index => $patient)
                @php
                    $charges = (float) ($patient->charges ?? 0);
                    $isPaid = ($patient->payment_status ?? '') === 'paid';
                    $received = $isPaid ? $charges : 0;
                    $pending = $isPaid ? 0 : $charges;
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <a href="{{ route('tenant.patients.show', $patient) }}" class="sehat-link-strong">{{ $patient->name }}</a>
                    </td>
                    <td>{{ $patient->company?->name ?: ($patient->isLocal() ? 'Local' : '—') }}</td>
                    <td>
                        @if($patient->isLocal())
                            —
                        @else
                            {{ $patient->contractor?->name ?: 'Direct' }}
                        @endif
                    </td>
                    <td>{{ $patient->mobile ?: '—' }}</td>
                    <td>{{ $patient->relationLabel() }}</td>
                    <td class="text-end">₹{{ number_format($charges, 2) }}</td>
                    <td>@include('partials.sehat-status-badge', ['status' => $patient->payment_status ?: 'unpaid'])</td>
                    <td>{{ $patient->paymentTypeLabel() ?: '—' }}</td>
                    <td class="text-end">₹{{ number_format($received, 2) }}</td>
                    <td class="text-end">₹{{ number_format($pending, 2) }}</td>
                </tr>
            @empty
                <tr class="sehat-empty-row">
                    <td colspan="11" class="text-center text-muted">No patients found for the selected filters.</td>
                </tr>
            @endforelse
            </tbody>
            @if($patients->isNotEmpty())
                <tfoot>
                    <tr class="fw-semibold">
                        <td colspan="6" class="text-end">Totals</td>
                        <td class="text-end">₹{{ number_format((float) ($summary['total_charges'] ?? 0), 2) }}</td>
                        <td colspan="2"></td>
                        <td class="text-end">₹{{ number_format((float) ($summary['total_received'] ?? 0), 2) }}</td>
                        <td class="text-end">₹{{ number_format((float) ($summary['total_pending'] ?? 0), 2) }}</td>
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
                    <div class="text-muted">Received ₹{{ number_format((float) $family['total_received'], 2) }} · Pending ₹{{ number_format((float) $family['total_pending'], 2) }}</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Relation</th>
                            <th class="text-end">Charges</th>
                            <th>Status</th>
                            <th>Type</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Pending</th>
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
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->relationLabel() }}</td>
                            <td class="text-end">₹{{ number_format($charges, 2) }}</td>
                            <td>@include('partials.sehat-status-badge', ['status' => $member->payment_status ?: 'unpaid'])</td>
                            <td>{{ $member->paymentTypeLabel() ?: '—' }}</td>
                            <td class="text-end">₹{{ number_format($received, 2) }}</td>
                            <td class="text-end">₹{{ number_format($pending, 2) }}</td>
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
