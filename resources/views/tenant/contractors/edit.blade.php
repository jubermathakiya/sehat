@extends('layouts.tenant')
@section('title','Edit Contractor')
@section('page_title', 'Edit Contractor')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Contractor</h1>
        <p class="sehat-page-subtitle mb-0">Update contractor details</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.contractors.update', $contractor) }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.contractors.index') }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.contractors._form', ['contractor' => $contractor, 'companies' => $companies, 'mode' => 'edit'])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.contractors.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
