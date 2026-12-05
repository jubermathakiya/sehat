@extends('layouts.tenant')

@section('title', 'Dashboard')
@section('page_title', 'Clinic Dashboard')

@section('content')
@if(!empty($financialYearLabel))
    <p class="sehat-page-subtitle mb-3">Showing {{ $financialYearLabel }} ({{ $financialYearPeriod }}). Counts on this page follow that financial year.</p>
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
@endsection
