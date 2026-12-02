@extends('layouts.superadmin')
@section('title', 'Edit Plan')
@section('page_title', 'Edit Plan')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit {{ $plan->name }}</h1>
        <p class="sehat-page-subtitle mb-0">Update plan pricing and limits</p>
    </div>
</div>
<div class="sehat-card">
    <form action="{{ route('superadmin.plans.update', $plan) }}"
          method="POST"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('superadmin.plans.index') }}"
          data-loading-text="Updating…">
        @csrf
        @method('PUT')
        @include('superadmin.plans._form', ['plan' => $plan, 'mode' => 'edit'])
        <div class="sehat-form-actions">
            <a href="{{ route('superadmin.plans.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update Plan</button>
        </div>
    </form>
</div>
@endsection
