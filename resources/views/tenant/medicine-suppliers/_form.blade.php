@php
    $supplier = $supplier ?? null;
    $mode = $mode ?? ($supplier ? 'edit' : 'create');
    $isCreate = $mode === 'create';
@endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Supplier name <span class="text-danger">*</span></label>
        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $supplier?->name) }}" data-sehat-required maxlength="255" autocomplete="organization">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Contact person</label>
        <input name="contact_person" class="form-control @error('contact_person') is-invalid @enderror" value="{{ old('contact_person', $supplier?->contact_person) }}" maxlength="255">
        @error('contact_person')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Mobile</label>
        <input name="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile', $supplier?->mobile) }}" maxlength="20" autocomplete="tel">
        @error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $supplier?->email) }}" maxlength="255" autocomplete="email">
        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select js-select2 @error('status') is-invalid @enderror" data-sehat-required data-placeholder="Select status" data-allow-clear="false">
            <option value="active" @selected(old('status', $supplier?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $supplier?->status) === 'inactive')>Inactive</option>
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">GST number</label>
        <input name="gst_number" class="form-control @error('gst_number') is-invalid @enderror" value="{{ old('gst_number', $supplier?->gst_number) }}" maxlength="32">
        @error('gst_number')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Drug license number</label>
        <input name="drug_license_number" class="form-control @error('drug_license_number') is-invalid @enderror" value="{{ old('drug_license_number', $supplier?->drug_license_number) }}" maxlength="64">
        @error('drug_license_number')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Address</label>
        <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2">{{ old('address', $supplier?->address) }}</textarea>
        @error('address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @if($isCreate)
    <div class="col-md-6">
        <label class="form-label">Opening balance</label>
        <input type="number" step="1" name="opening_balance" class="form-control js-amount @error('opening_balance') is-invalid @enderror" data-sehat-amount value="{{ old('opening_balance', 0) }}" min="0" placeholder="0">
        @error('opening_balance')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">Positive = you owe supplier</div>
    </div>
    @endif
</div>
