@php
    $company = $company ?? null;
    $mode = $mode ?? ($company ? 'edit' : 'create');
    $isEdit = $mode === 'edit' && $company;
    $action = $isEdit
        ? route('tenant.companies.update', $company)
        : route('tenant.companies.store');
@endphp
<form method="POST"
      action="{{ $action }}"
      enctype="multipart/form-data"
      data-sehat-ajax
      data-sehat-validate
      data-sehat-list="#sehat-list"
      data-loading-text="Saving…">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    @include('tenant.companies._form', ['company' => $company, 'mode' => $mode])

    <div class="sehat-form-actions mt-4 mb-0">
        <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sehat-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
    </div>
</form>
