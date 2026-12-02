@extends('layouts.tenant')
@section('title','Edit Patient')
@section('page_title', 'Edit Patient')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Patient</h1>
        <p class="sehat-page-subtitle mb-0">Update details without breaking family relationships</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.patients.update', $patient) }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.patients.show', $patient) }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.patients._form', [
            'patient' => $patient,
            'companies' => $companies,
            'contractors' => $contractors,
            'parent' => $parent ?? null,
            'parents' => $parents,
        ])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.patients.show', $patient) }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
