@php
    $plan = $plan ?? null;
    $mode = $mode ?? ($plan ? 'edit' : 'create');
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $plan?->name) }}" data-sehat-required maxlength="255">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select js-select2 @error('status') is-invalid @enderror" data-sehat-required data-placeholder="Select status" data-allow-clear="false">
            <option value="active" @selected(old('status', $plan?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $plan?->status) === 'inactive')>Inactive</option>
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Monthly <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="monthly_price" class="form-control @error('monthly_price') is-invalid @enderror" value="{{ old('monthly_price', $plan?->monthly_price ?? 0) }}" data-sehat-required>
        @error('monthly_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Quarterly <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="quarterly_price" class="form-control @error('quarterly_price') is-invalid @enderror" value="{{ old('quarterly_price', $plan?->quarterly_price ?? 0) }}" data-sehat-required>
        @error('quarterly_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Half-yearly <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="half_yearly_price" class="form-control @error('half_yearly_price') is-invalid @enderror" value="{{ old('half_yearly_price', $plan?->half_yearly_price ?? 0) }}" data-sehat-required>
        @error('half_yearly_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Yearly <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="yearly_price" class="form-control @error('yearly_price') is-invalid @enderror" value="{{ old('yearly_price', $plan?->yearly_price ?? 0) }}" data-sehat-required>
        @error('yearly_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Trial days</label>
        <input type="number" name="trial_days" class="form-control @error('trial_days') is-invalid @enderror" value="{{ old('trial_days', $plan?->trial_days ?? 14) }}">
        @error('trial_days')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Max doctors <span class="text-danger">*</span></label>
        <input type="number" name="max_doctors" class="form-control @error('max_doctors') is-invalid @enderror" value="{{ old('max_doctors', $plan?->max_doctors ?? 1) }}" data-sehat-required>
        @error('max_doctors')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Max staff <span class="text-danger">*</span></label>
        <input type="number" name="max_staff" class="form-control @error('max_staff') is-invalid @enderror" value="{{ old('max_staff', $plan?->max_staff ?? 5) }}" data-sehat-required>
        @error('max_staff')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Max patients</label>
        <input type="number" name="max_patients" class="form-control @error('max_patients') is-invalid @enderror" value="{{ old('max_patients', $plan?->max_patients) }}">
        @error('max_patients')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $plan?->description) }}</textarea>
        @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>
