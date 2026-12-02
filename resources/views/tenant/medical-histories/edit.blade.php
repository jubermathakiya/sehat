@extends('layouts.tenant')
@section('title','Edit Medical History')
@section('page_title', 'Edit Medical History')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Edit Medical History</h1>
        <p class="sehat-page-subtitle mb-0">Update visit details</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medical-histories.update', $history) }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medical-histories.index') }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.medical-histories._form', ['history' => $history])
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medical-histories.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update</button>
        </div>
    </form>
</div>
@endsection
