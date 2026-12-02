@extends('layouts.tenant')
@section('title','Edit Company')
@section('page_title', 'Edit Company')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Company</h1>
        <p class="sehat-page-subtitle mb-0">Update company details</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.companies.update', $company) }}"
          enctype="multipart/form-data"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.companies.index') }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.companies._form', ['company' => $company, 'mode' => 'edit'])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.companies.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
