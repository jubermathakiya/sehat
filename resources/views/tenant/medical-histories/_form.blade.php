@php
    $history = $history ?? null;
    $selectedPatient = $selectedPatient ?? null;
@endphp
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label">Patient <span class="text-danger">*</span></label>
        <select name="patient_id" class="form-select js-select2 @error('patient_id') is-invalid @enderror" data-sehat-required data-placeholder="Select patient" data-allow-clear="true">
            <option value="">Select</option>
            @foreach($patients as $p)
                <option value="{{ $p->id }}" @selected(old('patient_id', $history?->patient_id ?? $selectedPatient) == $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
        @error('patient_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Visit date <span class="text-danger">*</span></label>
        <input type="text" name="visit_date" class="form-control js-datepicker @error('visit_date') is-invalid @enderror" value="{{ old('visit_date', optional($history?->visit_date)->format('Y-m-d') ?? date('Y-m-d')) }}" data-sehat-required autocomplete="off" placeholder="YYYY-MM-DD">
        @error('visit_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-8">
        <label class="form-label">Diagnosis</label>
        <input name="diagnosis" class="form-control @error('diagnosis') is-invalid @enderror" value="{{ old('diagnosis', $history?->diagnosis) }}">
        @error('diagnosis')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Treatment details</label>
        <textarea name="treatment_details" class="form-control @error('treatment_details') is-invalid @enderror" rows="3">{{ old('treatment_details', $history?->treatment_details) }}</textarea>
        @error('treatment_details')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Allergies</label>
        <textarea name="allergies" class="form-control @error('allergies') is-invalid @enderror" rows="2">{{ old('allergies', $history?->allergies) }}</textarea>
        @error('allergies')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2">{{ old('notes', $history?->notes) }}</textarea>
        @error('notes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @if(!$history)
        <div class="col-md-6">
            <label class="form-label">Upload report</label>
            <input type="file" name="document" class="form-control @error('document') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
            @error('document')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">Document title</label>
            <input name="document_title" class="form-control @error('document_title') is-invalid @enderror" value="{{ old('document_title') }}" maxlength="255">
            @error('document_title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    @endif
</div>
