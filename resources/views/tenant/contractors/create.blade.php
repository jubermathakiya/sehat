@extends('layouts.tenant')
@section('title','Add Contractor')
@section('page_title', 'Add Contractor')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Add Contractor</h1>
        <p class="sehat-page-subtitle mb-0">Create a new contractor record</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.contractors.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.contractors.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.contractors._form', ['contractor' => null, 'companies' => $companies, 'mode' => 'create'])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.contractors.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save</button>
        </div>
    </form>
</div>
@endsection
