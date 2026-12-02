@php
    $patient = $patient ?? null;
    $mode = $mode ?? ($patient ? 'edit' : 'create');
    $isEdit = $mode === 'edit' && $patient;
    $action = $isEdit
        ? route('tenant.patients.update', $patient)
        : route('tenant.patients.store');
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

    @include('tenant.patients._form', [
        'patient' => $patient,
        'companies' => $companies,
        'contractors' => $contractors,
        'parent' => $parent ?? null,
        'parents' => $parents ?? collect(),
        'mode' => $mode,
    ])

    <div class="sehat-form-actions mt-4 mb-0">
        <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sehat-primary">{{ $isEdit ? 'Update' : 'Save Patient' }}</button>
    </div>
</form>
