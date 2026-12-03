@extends('layouts.tenant')
@section('title', 'Edit expense')
@section('page_title', 'Edit expense')
@section('content')
<div class="sehat-card">
    <div class="sehat-list-toolbar mb-3">
        <div class="sehat-list-heading">
            <h1 class="page-title">Edit expense</h1>
            <p class="sehat-page-subtitle mb-0">{{ $expense->expense_number }}</p>
        </div>
        <a href="{{ route('tenant.expenses.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>
    <form method="POST"
          action="{{ route('tenant.expenses.update', $expense) }}"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.expenses.index') }}"
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        @include('tenant.expenses._form', ['expense' => $expense, 'categories' => $categories, 'mode' => 'edit'])
        <div class="sehat-form-actions mt-4">
            <a href="{{ route('tenant.expenses.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update expense</button>
        </div>
    </form>
</div>
@endsection
