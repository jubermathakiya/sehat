@extends('layouts.tenant')

@section('title', 'Dashboard')
@section('page_title', 'Clinic Dashboard')

@section('content')
@if(!empty($financialYearLabel))
    <p class="sehat-page-subtitle mb-3">Showing {{ $financialYearLabel }} ({{ $financialYearPeriod }}). Counts and recent patients on this page follow that financial year.</p>
@endif
<div class="sehat-stat-grid mb-4">
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon teal"><i class="bi bi-people"></i></div>
        <div class="sehat-stat-label">Patients</div>
        <div class="sehat-stat-value">{{ $stats['total_patients'] ?? 0 }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon navy"><i class="bi bi-file-medical"></i></div>
        <div class="sehat-stat-label">Prescriptions</div>
        <div class="sehat-stat-value">{{ $stats['total_prescriptions'] ?? 0 }}</div>
    </div>
    <div class="sehat-stat-card">
        <div class="sehat-stat-icon orange"><i class="bi bi-file-earmark-medical"></i></div>
        <div class="sehat-stat-label">Prescriptions{{ !empty($stats['month_label']) ? ' ('.$stats['month_label'].')' : ' (this month)' }}</div>
        <div class="sehat-stat-value">{{ $stats['month_prescriptions'] ?? 0 }}</div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-12">
        <div class="sehat-card sehat-list-panel">
            <div class="sehat-list-toolbar mb-2">
                <div class="sehat-list-heading">
                    <h2 class="page-title">Recent Patients</h2>
                    <p class="sehat-page-subtitle mb-0">Latest registered patients</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table mb-0">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Mobile</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPatients ?? [] as $patient)
                            <tr>
                                <td>
                                    <a href="{{ route('tenant.patients.show', $patient) }}" class="fw-semibold text-sehat-navy text-decoration-none">{{ $patient->name }}</a>
                                </td>
                                <td class="text-muted small">{{ $patient->mobile ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr class="sehat-empty-row"><td colspan="2" class="text-center text-muted">No patients yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
