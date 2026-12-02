@extends('layouts.tenant')
@section('title','Edit Supplier')
@section('page_title', 'Edit Supplier')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Supplier</h1>
        <p class="sehat-page-subtitle mb-0">Update supplier details</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medicine-suppliers.update', $supplier) }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medicine-suppliers.show', $supplier) }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.medicine-suppliers._form', ['supplier' => $supplier, 'mode' => 'edit'])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medicine-suppliers.show', $supplier) }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
