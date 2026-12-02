@extends('layouts.tenant')
@section('title','Add Medicine')
@section('page_title', 'Add Medicine')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Add Medicine</h1>
        <p class="sehat-page-subtitle mb-0">Add a medicine to inventory</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medicines.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medicines.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.medicines._form')
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medicines.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save</button>
        </div>
    </form>
</div>
@endsection
