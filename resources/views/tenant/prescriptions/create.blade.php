@extends('layouts.tenant')
@section('title','Create Prescription')
@section('page_title', 'Create Prescription')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Create Prescription</h1>
        <p class="sehat-page-subtitle mb-0">Prescribe medicines for a patient</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.prescriptions.store') }}"
          id="rxForm"
          data-sehat-ajax
          data-sehat-validate
          data-loading-text="Saving…">
        @csrf
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <select name="patient_id" class="form-select js-select2 @error('patient_id') is-invalid @enderror" data-sehat-required data-placeholder="Select patient" data-allow-clear="false">
                    <option value="">Select patient</option>
                    @foreach($patients as $p)
                        <option value="{{ $p->id }}" @selected(old('patient_id') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                @error('patient_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Date <span class="text-danger">*</span></label>
                <input type="text" name="prescribed_date" class="form-control js-datepicker @error('prescribed_date') is-invalid @enderror" value="{{ sehat_date_input(old('prescribed_date', now())) }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
                @error('prescribed_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Diagnosis</label>
                <input name="diagnosis" class="form-control @error('diagnosis') is-invalid @enderror" value="{{ old('diagnosis') }}">
                @error('diagnosis')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Instructions</label>
                <input name="instructions" class="form-control @error('instructions') is-invalid @enderror" value="{{ old('instructions') }}">
                @error('instructions')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>

        <h5 class="mb-2">Medicines <span class="text-danger">*</span></h5>
        @error('items')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
        <div id="rxItems"></div>
        <button type="button" class="btn btn-sehat-outline btn-sm mb-3" id="addRxItem"><i class="bi bi-plus-lg"></i> Add medicine</button>

        <div class="sehat-form-actions">
            <a href="{{ route('tenant.prescriptions.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save Prescription</button>
        </div>
    </form>
</div>
@push('scripts')
<script>
(function () {
  const medicines = @json($medicines->map(fn ($m) => ['id' => $m->id, 'name' => $m->name]));
  let i = 0;

  function row(idx) {
    const opts = medicines.map(m => `<option value="${m.id}">${m.name}</option>`).join('');
    return `<div class="row g-2 mb-2 rx-row align-items-start">
      <div class="col-md-3">
        <select name="items[${idx}][medicine_id]" class="form-select js-select2" data-sehat-required data-placeholder="Medicine" data-allow-clear="false">
          <option value="">Medicine</option>${opts}
        </select>
      </div>
      <div class="col-md-2"><input name="items[${idx}][dosage]" class="form-control" placeholder="Dosage"></div>
      <div class="col-md-2"><input name="items[${idx}][frequency]" class="form-control" placeholder="Frequency"></div>
      <div class="col-md-2"><input name="items[${idx}][duration]" class="form-control" placeholder="Duration"></div>
      <div class="col-md-2"><input name="items[${idx}][instructions]" class="form-control" placeholder="Instructions"></div>
      <div class="col-md-1">
        <button type="button" class="btn btn-sehat-icon btn-sehat-icon-danger rx-remove" title="Remove"><i class="bi bi-trash"></i></button>
      </div>
    </div>`;
  }

  function addRow() {
    const $wrap = $('#rxItems');
    const $row = $(row(i++));
    $wrap.append($row);
    if (window.SehatUI) {
      SehatUI.select2($row);
    }
  }

  $('#addRxItem').on('click', function () {
    addRow();
  });

  $('#rxItems').on('click', '.rx-remove', function () {
    const $rows = $('#rxItems .rx-row');
    if ($rows.length <= 1) {
      return;
    }
    const $row = $(this).closest('.rx-row');
    $row.find('select.js-select2').each(function () {
      if (window.SehatUI) {
        SehatUI.destroySelect2(this);
      }
    });
    $row.remove();
  });

  addRow();
})();
</script>
@endpush
@endsection
