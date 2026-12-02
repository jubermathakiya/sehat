@extends('layouts.tenant')
@section('title','Add Medical History')
@section('page_title', 'Add Medical History')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Add Medical History</h1>
        <p class="sehat-page-subtitle mb-0">Record a patient visit</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medical-histories.store') }}"
          enctype="multipart/form-data"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medical-histories.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.medical-histories._form', ['history' => null])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medical-histories.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save</button>
        </div>
    </form>
</div>
@endsection
