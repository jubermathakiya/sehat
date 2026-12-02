@extends('layouts.tenant')
@section('title','Add Supplier')
@section('page_title', 'Add Supplier')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Add Supplier</h1>
        <p class="sehat-page-subtitle mb-0">Create a medicine supplier record</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medicine-suppliers.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medicine-suppliers.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.medicine-suppliers._form', ['supplier' => null, 'mode' => 'create'])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medicine-suppliers.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save</button>
        </div>
    </form>
</div>
@endsection
