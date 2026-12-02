@extends('layouts.superadmin')
@section('title', 'Add Plan')
@section('page_title', 'Add Plan')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">New Plan</h1>
        <p class="sehat-page-subtitle mb-0">Create a subscription plan</p>
    </div>
</div>
<div class="sehat-card">
    <form action="{{ route('superadmin.plans.store') }}"
          method="POST"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('superadmin.plans.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('superadmin.plans._form', ['plan' => null, 'mode' => 'create'])
        <div class="sehat-form-actions">
            <a href="{{ route('superadmin.plans.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Create Plan</button>
        </div>
    </form>
</div>
@endsection
