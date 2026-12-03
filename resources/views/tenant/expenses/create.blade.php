@extends('layouts.tenant')
@section('title', 'Add expense')
@section('page_title', 'Add expense')
@section('content')
<div class="sehat-card">
    <div class="sehat-list-toolbar mb-3">
        <div class="sehat-list-heading">
            <h1 class="page-title">Add expense</h1>
            <p class="sehat-page-subtitle mb-0">Record an outgoing business payment</p>
        </div>
        <a href="{{ route('tenant.expenses.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
    <form method="POST"
          action="{{ route('tenant.expenses.store') }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.expenses.index') }}"
          data-loading-text="Saving…">
        @csrf
        @include('tenant.expenses._form', ['expense' => null, 'categories' => $categories, 'mode' => 'create'])
        <div class="sehat-form-actions mt-4">
            <a href="{{ route('tenant.expenses.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save expense</button>
        </div>
    </form>
</div>
@endsection
