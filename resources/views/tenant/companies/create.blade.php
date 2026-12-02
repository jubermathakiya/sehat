@extends('layouts.tenant')
@section('title','Add Company')
@section('page_title', 'Add Company')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Add Company</h1>
        <p class="sehat-page-subtitle mb-0">Create a new company record</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.companies.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.companies.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.companies._form', ['company' => null, 'mode' => 'create'])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.companies.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save</button>
        </div>
    </form>
</div>
@endsection
