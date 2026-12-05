<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Patient Report — {{ $month_label }}</title>
    <style>
        @page { margin: 28px 32px 36px; }

        /* Open Sans — clear, readable in DomPDF print */
        @font-face {
            font-family: 'Open Sans';
            font-style: normal;
            font-weight: 400;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/OpenSans-Regular.ttf')) }}') format('truetype');
        }
        @font-face {
            font-family: 'Open Sans';
            font-style: normal;
            font-weight: 600;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/OpenSans-SemiBold.ttf')) }}') format('truetype');
        }
        @font-face {
            font-family: 'Open Sans';
            font-style: normal;
            font-weight: 700;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/OpenSans-Bold.ttf')) }}') format('truetype');
        }

        /*
         * Consistent Sehat report palette (enterprise):
         * Navy  #0B1F3A — structure / brand / headers
         * Teal  #0D9488 — single accent (rules + totals)
         * Red   #B91C1C — due / outstanding only
         * Border #E2E8F0 · Surface #F4F7FB · Muted #64748B
         */
        body {
            font-family: 'Open Sans', DejaVu Sans, sans-serif;
            color: #0B1F3A;
            font-size: 12px;
            line-height: 1.55;
            margin: 0;
            padding: 0;
        }

        /* Header */
        .doc-banner {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        .doc-banner td {
            vertical-align: middle;
            padding: 0 0 12px;
            border-bottom: 3px solid #0D9488;
        }
        .brand-name {
            font-size: 22px;
            font-weight: 700;
            color: #0D9488;
            letter-spacing: 0.15px;
            margin: 0;
            line-height: 1.2;
        }
        .brand-sub {
            font-size: 10px;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            margin-top: 4px;
            font-weight: 600;
        }
        .doc-title-block {
            text-align: right;
        }
        .doc-type {
            font-size: 15px;
            font-weight: 700;
            color: #0B1F3A;
            margin: 0;
        }
        .doc-ref {
            font-size: 10px;
            color: #64748B;
            margin-top: 4px;
        }

        /* Meta strip */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 12px;
            background: transparent;
        }
        .meta-table td {
            padding: 9px 11px;
            border: 1px solid #E2E8F0;
            width: 25%;
            vertical-align: top;
            background: transparent;
        }
        .meta-label {
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748B;
            margin-bottom: 3px;
        }
        .meta-value {
            font-size: 12.5px;
            font-weight: 700;
            color: #0B1F3A;
        }

        /* Scope / filter bar */
        .scope-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .scope-table td {
            padding: 10px 12px;
            border: 1px solid #E2E8F0;
            background: transparent;
            width: 50%;
            vertical-align: top;
        }
        .scope-label {
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748B;
        }
        .scope-value {
            font-size: 13px;
            font-weight: 700;
            color: #0B1F3A;
            margin-top: 3px;
        }

        /* Section titles */
        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0B1F3A;
            border-bottom: 2px solid #0D9488;
            padding-bottom: 5px;
            margin: 18px 0 10px;
        }

        /* Payment summary */
        .payment-summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .payment-summary td {
            width: 33.33%;
            padding: 12px 12px;
            vertical-align: top;
            border: 1px solid #E2E8F0;
            background: transparent;
        }
        .payment-summary .total-cell {
            border-left: 3px solid #0D9488;
        }
        .payment-summary .due-cell {
            border-left: 3px solid #B91C1C;
        }
        .payment-summary .total-due-cell {
            border-left: 3px solid #B45309;
        }
        .pay-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
        }
        .pay-value {
            font-size: 17px;
            font-weight: 700;
            margin-top: 5px;
        }
        .pay-value.total { color: #0D9488; }
        .pay-value.due { color: #B91C1C; }
        .pay-value.total-due { color: #B45309; }
        .pay-hint {
            font-size: 10px;
            color: #64748B;
            margin-top: 4px;
        }

        /* Main patient table */
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.data th {
            background: #0D9488;
            color: #ffffff;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 9px 10px;
            text-align: left;
            border: 1px solid #0D9488;
            font-weight: 700;
        }
        table.data th.text-right,
        table.data td.text-right {
            text-align: right;
        }
        table.data td {
            padding: 8px 10px;
            border: 1px solid #E2E8F0;
            font-size: 12px;
            vertical-align: middle;
            color: #0B1F3A;
        }
        table.data tr.alt td {
            background: #F4F7FB;
        }
        table.data tfoot td {
            background: #F4F7FB;
            font-weight: 700;
            border: 1px solid #E2E8F0;
            border-top: 2px solid #0D9488;
            padding: 9px 10px;
            color: #0B1F3A;
            font-size: 12px;
        }
        .empty-row {
            text-align: center;
            color: #64748B;
            padding: 16px !important;
        }

        /* Family blocks — border only */
        .family {
            margin-bottom: 14px;
            page-break-inside: avoid;
            border: 1px solid #E2E8F0;
        }
        .family-head {
            background: transparent;
            color: #0B1F3A;
            padding: 10px 12px;
            border: 0;
            border-bottom: 1px solid #E2E8F0;
            font-size: 12.5px;
        }
        .family-head .muted {
            color: #64748B;
            font-size: 11px;
        }
        .family-total {
            float: right;
            font-size: 12px;
            color: #0D9488;
            font-weight: 700;
        }
        table.data-family {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        table.data-family th {
            background: transparent;
            color: #64748B;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 12px;
            text-align: left;
            border: 0;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 700;
        }
        table.data-family th.text-right,
        table.data-family td.text-right {
            text-align: right;
        }
        table.data-family td {
            padding: 8px 12px;
            border: 0;
            border-bottom: 1px solid #E2E8F0;
            font-size: 12px;
            vertical-align: middle;
            background: transparent;
            color: #0B1F3A;
        }
        table.data-family tr:last-child td {
            border-bottom: 0;
        }
    </style>
</head>
<body>
    {{-- Document header --}}
    <table class="doc-banner">
        <tr>
            <td style="width:58%;">
                <div class="brand-name">{{ $clinicName }}</div>
                <div class="brand-sub">Healthcare Management System</div>
            </td>
            <td class="doc-title-block" style="width:42%;">
                <div class="doc-type">Monthly Patient Report</div>
                <div class="doc-ref">Generated {{ $generatedAt->format('d-m-Y, h:i A') }}</div>
            </td>
        </tr>
    </table>

    {{-- Report parameters --}}
    <table class="meta-table">
        <tr>
            <td>
                <div class="meta-label">Reporting Period</div>
                <div class="meta-value">{{ $month_label }}</div>
            </td>
            <td>
                <div class="meta-label">Financial Year</div>
                <div class="meta-value">{{ $financial_year_label ?? '—' }}</div>
            </td>
            <td>
                <div class="meta-label">Patients Listed</div>
                <div class="meta-value">{{ $summary['patients'] }}</div>
            </td>
            <td>
                <div class="meta-label">Family Groups</div>
                <div class="meta-value">{{ $summary['families'] }}</div>
            </td>
        </tr>
    </table>

    @if(!empty($company) || !empty($contractor?->name))
        <table class="scope-table">
            <tr>
                @if(!empty($company))
                    <td @if(empty($contractor?->name)) style="width:100%;" @endif>
                        <div class="scope-label">Company</div>
                        <div class="scope-value">{{ $company->name }}</div>
                    </td>
                @endif
                @if(!empty($contractor?->name))
                    <td @if(empty($company)) style="width:100%;" @endif>
                        <div class="scope-label">Contractor</div>
                        <div class="scope-value">{{ $contractor->name }}</div>
                    </td>
                @endif
            </tr>
        </table>
    @endif

    @php
        $previousDue = (float) ($summary['previous_due'] ?? 0);
        $currentDue = (float) ($summary['current_month_pending'] ?? 0);
        $totalDue = $previousDue + $currentDue;
    @endphp
    {{-- Payment summary: charges, previous due, total due --}}
    <div class="section-title">Payment Summary</div>
    <table class="payment-summary">
        <tr>
            <td class="total-cell">
                <div class="pay-label">Total Amount</div>
                <div class="pay-value total">Rs. {{ number_format((float) $summary['total_charges'], 2) }}</div>
                <div class="pay-hint">Sum of patient charges for {{ $month_label }}</div>
            </td>
            <td class="due-cell">
                <div class="pay-label">Previous Due Amount</div>
                <div class="pay-value due">Rs. {{ number_format($previousDue, 2) }}</div>
                <div class="pay-hint">Outstanding before {{ $month_label }}</div>
            </td>
            <td class="total-due-cell">
                <div class="pay-label">Total Due Amount</div>
                <div class="pay-value total-due">Rs. {{ number_format($totalDue, 2) }}</div>
                <div class="pay-hint">Previous due + current period due</div>
            </td>
        </tr>
    </table>

    {{-- Patient listing --}}
    <div class="section-title">Patient-wise Details</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width:36px;">#</th>
                <th>Patient Name</th>
                <th style="width:110px;">Mobile</th>
                <th style="width:100px;">Payment Status</th>
                <th class="text-right" style="width:110px;">Charges (Rs.)</th>
            </tr>
        </thead>
        <tbody>
        @forelse($patients as $index => $patient)
            @php
                $statusKey = $patient->payment_status ?: ($patient->isLocal() ? 'paid' : 'unpaid');
                $statusLabel = $patient->paymentStatusLabel() ?: ucfirst($statusKey);
                $isPaid = $statusKey === 'paid';
            @endphp
            <tr class="{{ $index % 2 === 1 ? 'alt' : '' }}">
                <td>{{ $index + 1 }}</td>
                <td>{{ $patient->name }}</td>
                <td>{{ $patient->mobile ?: '—' }}</td>
                <td style="color:{{ $isPaid ? '#0D9488' : '#B91C1C' }}; font-weight:600;">{{ $statusLabel }}</td>
                <td class="text-right">{{ number_format((float) ($patient->charges ?? 0), 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="empty-row">No patients found for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
        @if($patients->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right">Total Amount</td>
                    <td class="text-right">{{ number_format((float) $summary['total_charges'], 2) }}</td>
                </tr>
                <tr>
                    <td colspan="4" class="text-right">Due Amount (Current Period)</td>
                    <td class="text-right" style="color:#B91C1C;">{{ number_format((float) ($summary['current_month_pending'] ?? 0), 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if(($families ?? collect())->isNotEmpty())
        <div class="section-title">Family-wise Breakdown</div>
        @foreach($families as $family)
            <div class="family">
                <div class="family-head">
                    <strong>{{ $family['head']->name }}</strong>
                    <span class="muted"> — Head of Family</span>
                    <span class="family-total">
                        Family Total: Rs. {{ number_format((float) $family['total_charges'], 2) }}
                    </span>
                </div>
                <table class="data-family">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th style="width:140px;">Relation</th>
                            <th class="text-right" style="width:120px;">Charges (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($family['members'] as $member)
                        <tr>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->relationLabel() }}</td>
                            <td class="text-right">{{ number_format((float) ($member->charges ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif

</body>
</html>
