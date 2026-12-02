@php
    $supplier = $supplier ?? null;
    $mode = $mode ?? ($supplier ? 'edit' : 'create');
    $isEdit = $mode === 'edit' && $supplier;
    $action = $isEdit
        ? route('tenant.medicine-suppliers.update', $supplier)
        : route('tenant.medicine-suppliers.store');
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

    @include('tenant.medicine-suppliers._form', ['supplier' => $supplier, 'mode' => $mode])

    <div class="sehat-form-actions mt-4 mb-0">
        <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sehat-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
    </div>
</form>
