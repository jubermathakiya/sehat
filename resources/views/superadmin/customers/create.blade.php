@extends('layouts.superadmin')
@section('title', 'Add Customer')
@section('page_title', 'Add Customer')
@section('content')
<div class="sehat-page-header">
    <p class="sehat-page-subtitle mb-0">Provision a new clinic with its own isolated database</p>
    <a href="{{ route('superadmin.customers.index') }}" class="btn btn-sehat-ghost">Back to list</a>
</div>

<div class="sehat-card">
    <form method="POST"
          action="{{ route('superadmin.customers.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-loading-text="Provisioning…">
        @csrf
        @include('superadmin.customers._form')
        <div class="sehat-form-actions">
            <a href="{{ route('superadmin.customers.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary" data-loading-text="Provisioning…">
                <i class="bi bi-database-add"></i> Create & Provision Database
            </button>
        </div>
    </form>
</div>
@endsection
