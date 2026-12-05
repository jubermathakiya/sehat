@extends('layouts.tenant')
@section('title', $patient->name)
@section('page_title', $patient->name)
@section('content')
@php
    $isLocal = $patient->isLocal();
    $root = $isLocal ? null : ($familyRoot ?? ($patient->isFamilyHead() ? $patient : $patient->parent));
@endphp

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
        <h1 class="page-title mb-1">{{ $patient->name }}</h1>
        <p class="text-muted mb-0">
            {{ $patient->registrationModeLabel() }}
            @unless($isLocal)
                · {{ $patient->relationLabel() }}
                @if($patient->company)
                    · {{ $patient->company->name }}
                @endif
            @endunless
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @unless($isLocal)
            <a href="{{ route('tenant.patients.create', ['parent_id' => ($root?->id ?? $patient->id)]) }}" class="btn btn-sehat-teal">
                <i class="bi bi-people"></i> Add Family Member
            </a>
        @endunless
        <a href="{{ route('tenant.patient-accounts.show', $patient) }}" class="btn btn-sehat-outline">
            <i class="bi bi-wallet2"></i> Account
        </a>
        <a href="{{ route('tenant.patients.edit', $patient) }}" class="btn btn-sehat-outline">
            <i class="bi bi-pencil"></i> Edit
        </a>
        <a href="{{ route('tenant.patients.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
</div>

<ul class="nav nav-tabs sehat-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-profile" data-bs-toggle="tab" data-bs-target="#pane-profile" type="button" role="tab">Profile</button>
    </li>
    @unless($isLocal)
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-family" data-bs-toggle="tab" data-bs-target="#pane-family" type="button" role="tab">Family hierarchy</button>
        </li>
    @endunless
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-visits" data-bs-toggle="tab" data-bs-target="#pane-visits" type="button" role="tab">Visits &amp; medical records</button>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="pane-profile" role="tabpanel">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="sehat-card mb-3">
                    <h5 class="mb-3">Profile</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="text-muted small">Registration</div>
                            <div>{{ $patient->registrationModeLabel() }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Date</div>
                            <div>{{ optional($patient->registration_date)->format('d-m-Y') ?: '—' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Company</div>
                            <div>{{ $patient->company?->name ?: '—' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Contractor</div>
                            <div>
                                @if($isLocal)
                                    —
                                @else
                                    {{ $patient->contractor?->name ?: 'Company patient' }}
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Mobile</div>
                            <div>{{ $patient->mobile ?: '—' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Gender</div>
                            <div>{{ $patient->gender ? ucfirst($patient->gender) : '—' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Status</div>
                            <div>@include('partials.sehat-status-badge', ['status' => $patient->status])</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Payment status</div>
                            <div>@include('partials.sehat-status-badge', ['status' => $patient->accountStatus()])</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Payment type</div>
                            <div>{{ $patient->payment_type ? $patient->paymentTypeLabel() : '—' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Paid / Outstanding</div>
                            <div>₹{{ number_format((float) $patient->total_paid, 2) }} / ₹{{ number_format((float) $patient->outstanding_balance, 2) }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted small">Address</div>
                            <div>{{ $patient->address ?: '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="sehat-card">
                    <h5 class="mb-3">Prescriptions</h5>
                    @forelse($patient->prescriptions->take(5) as $p)
                        <div class="small border-bottom py-2">
                            <a href="{{ route('tenant.prescriptions.show', $p) }}">{{ $p->prescription_no }}</a>
                        </div>
                    @empty
                        <p class="text-muted mb-0">None</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @unless($isLocal)
    <div class="tab-pane fade" id="pane-family" role="tabpanel">
        <div class="sehat-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="mb-1">Family hierarchy</h5>
                    <p class="text-muted small mb-0">
                        Family links are independent of contractor. Every member stays on the same company;
                        contractor may match the head or another contractor under that company.
                    </p>
                </div>
                @if($root)
                    <a href="{{ route('tenant.patients.create', ['parent_id' => $root->id]) }}" class="btn btn-sehat-primary btn-sm">
                        <i class="bi bi-plus-lg"></i> Add member
                    </a>
                @endif
            </div>

            @if($root)
                <div class="sehat-family-tree" data-family-tree>
                    <details class="sehat-family-node" open>
                        <summary class="sehat-family-summary {{ $patient->id === $root->id ? 'is-current' : '' }}">
                            <span class="sehat-family-name">{{ $root->name }}</span>
                            <span class="sehat-chip sehat-chip-muted">Head of Family</span>
                            <a href="{{ route('tenant.patients.show', $root) }}" class="sehat-family-link" onclick="event.stopPropagation()">View</a>
                        </summary>
                        <ul class="sehat-family-children">
                            @forelse($root->familyMembers as $member)
                                <li>
                                    <div class="sehat-family-summary {{ $patient->id === $member->id ? 'is-current' : '' }}">
                                        <span class="sehat-family-name">{{ $member->name }}</span>
                                        <span class="sehat-chip">{{ $member->relationLabel() }}</span>
                                        <span class="text-muted small">{{ $member->contractor?->name ?: 'Direct' }}</span>
                                        <a href="{{ route('tenant.patients.show', $member) }}" class="sehat-family-link">View</a>
                                    </div>
                                </li>
                            @empty
                                <li class="text-muted">No family members registered yet.</li>
                            @endforelse
                        </ul>
                    </details>
                </div>
            @else
                <p class="text-muted mb-0">Family head record is missing.</p>
            @endif
        </div>
    </div>
    @endunless

    <div class="tab-pane fade" id="pane-visits" role="tabpanel">
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="sehat-card">
                    <h5 class="mb-3">Record visit</h5>
                    <form method="POST"
                          action="{{ route('tenant.patients.visits.store', $patient) }}"
                          enctype="multipart/form-data"
                          data-sehat-ajax
                          data-sehat-validate
                          data-sehat-redirect="{{ route('tenant.patients.show', $patient) }}#pane-visits"
                          data-loading-text="Saving…">
                        @csrf
                        @include('tenant.patients._visit_form', ['patient' => $patient])
                        <div class="sehat-form-actions mt-3 mb-0">
                            <button type="submit" class="btn btn-sehat-primary">Save visit</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="sehat-card">
                    <h5 class="mb-3">Visit history</h5>
                    @forelse($patient->medicalHistories as $h)
                        <div class="sehat-visit-item">
                            <div class="d-flex justify-content-between gap-2 flex-wrap">
                                <strong>{{ $h->visit_date->format('d-m-Y') }}</strong>
                            </div>
                            <div class="mt-1">{{ $h->diagnosis ?: 'No diagnosis recorded' }}</div>
                            @if($h->treatment_details)
                                <div class="text-muted small mt-1">{{ $h->treatment_details }}</div>
                            @endif
                            @if($h->documents->isNotEmpty())
                                <div class="mt-2 d-flex flex-wrap gap-2">
                                    @foreach($h->documents as $doc)
                                        <a class="btn btn-sehat-ghost btn-sm" href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" rel="noopener">
                                            <i class="bi bi-paperclip"></i> {{ $doc->title }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">No visits or medical records yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (window.location.hash === '#pane-visits') {
    var trigger = document.querySelector('#tab-visits');
    if (trigger && window.bootstrap) {
      window.bootstrap.Tab.getOrCreateInstance(trigger).show();
    }
  }
});
</script>
@endpush
