@php
    $company = $company ?? null;
    $mode = $mode ?? ($company ? 'edit' : 'create');
    $isCreate = $mode === 'create';
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Company name <span class="text-danger">*</span></label>
        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $company?->name) }}" data-sehat-required maxlength="50" autocomplete="organization">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select js-select2 @error('status') is-invalid @enderror" data-sehat-required data-placeholder="Select status" data-allow-clear="true">
            <option value="">Select status</option>
            <option value="active" @selected(old('status', $company?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $company?->status) === 'inactive')>Inactive</option>
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Address</label>
        <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $company?->address) }}" maxlength="255" autocomplete="street-address">
        @error('address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Remark</label>
        <input name="remark" class="form-control @error('remark') is-invalid @enderror" value="{{ old('remark', $company?->remark) }}" maxlength="255">
        @error('remark')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @unless($isCreate)
    <div class="col-md-6">
        <label class="form-label">Logo</label>
        <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
        @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @if($company?->logo)
            <div class="form-text">Current logo on file. Upload a new image to replace it.</div>
        @endif
    </div>
    @endunless
</div>
