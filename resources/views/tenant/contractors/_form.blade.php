@php
    $contractor = $contractor ?? null;
    $mode = $mode ?? ($contractor ? 'edit' : 'create');
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $contractor?->name) }}" data-sehat-required maxlength="50" autocomplete="name">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select js-select2 @error('status') is-invalid @enderror" data-sehat-required data-placeholder="Select status" data-allow-clear="true">
            <option value="">Select status</option>
            <option value="active" @selected(old('status', $contractor?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $contractor?->status) === 'inactive')>Inactive</option>
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Mobile <span class="text-danger">*</span></label>
        <input name="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile', $contractor?->mobile) }}" data-sehat-required maxlength="20" autocomplete="tel">
        @error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Alternate mobile</label>
        <input name="alternate_mobile" class="form-control @error('alternate_mobile') is-invalid @enderror" value="{{ old('alternate_mobile', $contractor?->alternate_mobile) }}" maxlength="20">
        @error('alternate_mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $contractor?->email) }}" maxlength="255" autocomplete="email">
        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Associated companies <span class="text-danger">*</span></label>
        <select name="companies[]"
                class="form-select js-select2 @error('companies') is-invalid @enderror"
                multiple
                data-sehat-required
                data-placeholder="Select companies"
                data-allow-clear="false">
            @foreach($companies as $company)
                <option value="{{ $company->id }}" @selected(collect(old('companies', $contractor?->companies?->pluck('id')->all() ?? []))->contains($company->id))>{{ $company->name }}</option>
            @endforeach
        </select>
        @error('companies')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @error('companies.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Address</label>
        <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $contractor?->address) }}" maxlength="255" autocomplete="street-address">
        @error('address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Remarks</label>
        <input name="remarks" class="form-control @error('remarks') is-invalid @enderror" value="{{ old('remarks', $contractor?->remarks) }}" maxlength="255">
        @error('remarks')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>
