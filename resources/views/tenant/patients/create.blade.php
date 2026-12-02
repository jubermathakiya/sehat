@extends('layouts.tenant')
@section('title','Add Patient')
@section('page_title', 'Add Patient')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">
            Add Patient
            @if($parent)
                <span class="fs-6 text-muted">— Family of {{ $parent->name }}</span>
            @endif
        </h1>
        <p class="sehat-page-subtitle mb-0">Register under a company (with optional contractor) and set family hierarchy</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.patients.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ $parent ? route('tenant.patients.show', $parent) : route('tenant.patients.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.patients._form', [
            'patient' => null,
            'companies' => $companies,
            'contractors' => $contractors,
            'parent' => $parent,
            'parents' => $parents,
        ])
        <div class="sehat-form-actions">
            <a href="{{ $parent ? route('tenant.patients.show', $parent) : route('tenant.patients.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save Patient</button>
        </div>
    </form>
</div>
@endsection
