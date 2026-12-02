<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Report - {{ $month_label }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0B1F3A; font-size: 11px; line-height: 1.4; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #0D9488; }
        h2 { font-size: 13px; margin: 18px 0 8px; color: #0B1F3A; border-bottom: 1px solid #D7E0EA; padding-bottom: 4px; }
        .meta { color: #5B6B7C; margin-bottom: 12px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary td { border: 1px solid #D7E0EA; padding: 8px; width: 20%; vertical-align: top; }
        .summary .label { color: #5B6B7C; font-size: 10px; text-transform: uppercase; }
        .summary .value { font-size: 14px; font-weight: bold; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #D7E0EA; padding: 5px 6px; text-align: left; }
        table.data th { background: #F4F7FB; font-size: 10px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .family { margin-bottom: 12px; page-break-inside: avoid; }
        .family-head { background: #F4F7FB; padding: 6px 8px; border: 1px solid #D7E0EA; border-bottom: 0; }
        .muted { color: #5B6B7C; }
        .footer { margin-top: 18px; color: #5B6B7C; font-size: 9px; }
    </style>
</head>
<body>
    <h1>{{ $clinicName }} — Monthly Report</h1>
    <div class="meta">
        Period: <strong>{{ $month_label }}</strong>
        @if(!empty($financial_year_label)) · Financial year: <strong>{{ $financial_year_label }}</strong> @endif
        @if(!empty($company)) · Company: <strong>{{ $company->name }}</strong> @endif
        @if(!empty($contractor)) · Contractor: <strong>{{ $contractor->name }}</strong> @endif
        <br>Generated: {{ $generatedAt->format('d M Y, h:i A') }}
    </div>

    <h2>Financial Summary</h2>
    <table class="summary">
        <tr>
            <td>
                <div class="label">Patients</div>
                <div class="value">{{ $summary['patients'] }}</div>
            </td>
            <td>
                <div class="label">Families</div>
                <div class="value">{{ $summary['families'] }}</div>
            </td>
            <td>
                <div class="label">Total Charges</div>
                <div class="value">Rs. {{ number_format((float) $summary['total_charges'], 2) }}</div>
            </td>
            <td>
                <div class="label">Received</div>
                <div class="value">Rs. {{ number_format((float) $summary['total_received'], 2) }}</div>
            </td>
            <td>
                <div class="label">Pending</div>
                <div class="value">Rs. {{ number_format((float) $summary['total_pending'], 2) }}</div>
            </td>
        </tr>
    </table>

    <h2>Patient-wise Details</h2>
    <table class="data">
        <thead>
            <tr>
                <th>#</th>
                <th>Patient</th>
                <th>Company</th>
                <th>Contractor</th>
                <th>Relation</th>
                <th class="text-right">Charges</th>
                <th>Status</th>
                <th>Type</th>
                <th class="text-right">Received</th>
                <th class="text-right">Pending</th>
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
                <td>{{ $patient->name }}</td>
                <td>{{ $patient->company?->name ?: ($patient->isLocal() ? 'Local' : '—') }}</td>
                <td>{{ $patient->isLocal() ? '—' : ($patient->contractor?->name ?: 'Direct') }}</td>
                <td>{{ $patient->relationLabel() }}</td>
                <td class="text-right">{{ number_format($charges, 2) }}</td>
                <td>{{ $patient->paymentStatusLabel() }}</td>
                <td>{{ $patient->paymentTypeLabel() ?: '—' }}</td>
                <td class="text-right">{{ number_format($received, 2) }}</td>
                <td class="text-right">{{ number_format($pending, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="10" style="text-align:center;">No patients found for the selected filters.</td></tr>
        @endforelse
        </tbody>
        @if($patients->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right"><strong>Totals</strong></td>
                    <td class="text-right"><strong>{{ number_format((float) $summary['total_charges'], 2) }}</strong></td>
                    <td colspan="2"></td>
                    <td class="text-right"><strong>{{ number_format((float) $summary['total_received'], 2) }}</strong></td>
                    <td class="text-right"><strong>{{ number_format((float) $summary['total_pending'], 2) }}</strong></td>
                </tr>
            </tfoot>
        @endif
    </table>

    <h2>Family-wise Breakdown</h2>
    @forelse($families as $family)
        <div class="family">
            <div class="family-head">
                <strong>{{ $family['head']->name }}</strong>
                <span class="muted"> — Head of Family</span>
                <span style="float:right;">
                    Family total: <strong>Rs. {{ number_format((float) $family['total_charges'], 2) }}</strong>
                    · Received Rs. {{ number_format((float) $family['total_received'], 2) }}
                    · Pending Rs. {{ number_format((float) $family['total_pending'], 2) }}
                </span>
            </div>
            <table class="data" style="margin-bottom:0;">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Relation</th>
                        <th class="text-right">Charges</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th class="text-right">Received</th>
                        <th class="text-right">Pending</th>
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
                        <td class="text-right">{{ number_format($charges, 2) }}</td>
                        <td>{{ $member->paymentStatusLabel() }}</td>
                        <td>{{ $member->paymentTypeLabel() ?: '—' }}</td>
                        <td class="text-right">{{ number_format($received, 2) }}</td>
                        <td class="text-right">{{ number_format($pending, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">No family groups for the selected filters.</p>
    @endforelse

    <div class="footer">
        This report includes patients registered in {{ $month_label }}
        @if(!empty($company) || !empty($contractor)) matching the selected company/contractor filters @endif.
        Amounts are based on patient charges and payment status.
    </div>
</body>
</html>
