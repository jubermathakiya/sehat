@php
    $expense = $expense ?? null;
    $mode = $mode ?? ($expense ? 'edit' : 'create');
    $isEdit = $mode === 'edit' && $expense;
    $action = $isEdit
        ? route('tenant.expenses.update', $expense)
        : route('tenant.expenses.store');
@endphp
<form method="POST"
      action="{{ $action }}"
      data-sehat-ajax
      data-sehat-validate
      data-sehat-list="#sehat-list"
      data-loading-text="Saving…">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    @include('tenant.expenses._form', ['expense' => $expense, 'categories' => $categories, 'mode' => $mode])

    <div class="sehat-form-actions mt-4 mb-0">
        <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sehat-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
    </div>
</form>
