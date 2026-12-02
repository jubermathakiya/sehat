@php
    $contractor = $contractor ?? null;
    $mode = $mode ?? ($contractor ? 'edit' : 'create');
    $isEdit = $mode === 'edit' && $contractor;
    $action = $isEdit
        ? route('tenant.contractors.update', $contractor)
        : route('tenant.contractors.store');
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

    @include('tenant.contractors._form', [
        'contractor' => $contractor,
        'companies' => $companies,
        'mode' => $mode,
    ])

    <div class="sehat-form-actions mt-4 mb-0">
        <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sehat-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
    </div>
</form>
