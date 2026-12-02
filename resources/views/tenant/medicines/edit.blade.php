@extends('layouts.tenant')
@section('title','Edit Medicine')
@section('page_title', 'Edit Medicine')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Medicine</h1>
        <p class="sehat-page-subtitle mb-0">Update medicine details</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medicines.update', $medicine) }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medicines.index') }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.medicines._form')
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medicines.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
