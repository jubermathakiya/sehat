@extends('layouts.superadmin')
@section('title', 'Edit Customer')
@section('page_title', 'Edit Customer')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Customer</h1>
        <p class="sehat-page-subtitle mb-0">{{ $customer->clinic_name }} · <code>{{ $customer->tenant_code }}</code></p>
    </div>
    <a href="{{ route('superadmin.customers.show', $customer) }}" class="btn btn-sehat-ghost">Back</a>
</div>

<div class="sehat-card">
    <form method="POST"
          action="{{ route('superadmin.customers.update', $customer) }}"
          data-sehat-ajax
          data-sehat-validate
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('superadmin.customers._form', ['editing' => true])
        <div class="sehat-form-actions">
            <a href="{{ route('superadmin.customers.show', $customer) }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
