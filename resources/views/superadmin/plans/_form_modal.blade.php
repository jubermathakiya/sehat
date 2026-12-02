@php
    $plan = $plan ?? null;
    $mode = $mode ?? ($plan ? 'edit' : 'create');
    $isEdit = $mode === 'edit' && $plan;
    $action = $isEdit
        ? route('superadmin.plans.update', $plan)
        : route('superadmin.plans.store');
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

    @include('superadmin.plans._form', ['plan' => $plan, 'mode' => $mode])

    <div class="sehat-form-actions mt-4 mb-0">
        <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sehat-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
    </div>
</form>
