@php($medicine = $medicine ?? null)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $medicine?->name) }}" data-sehat-required maxlength="255">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Category</label>
        <select name="medicine_category_id" class="form-select js-select2 @error('medicine_category_id') is-invalid @enderror" data-placeholder="Select category" data-allow-clear="true">
            <option value="">—</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected(old('medicine_category_id', $medicine?->medicine_category_id) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        @error('medicine_category_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Or new category</label>
        <input name="category_name" class="form-control @error('category_name') is-invalid @enderror" value="{{ old('category_name') }}" maxlength="255">
        @error('category_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Composition</label>
        <input name="composition" class="form-control @error('composition') is-invalid @enderror" value="{{ old('composition', $medicine?->composition) }}" maxlength="255">
        @error('composition')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Manufacturer</label>
        <input name="manufacturer" class="form-control @error('manufacturer') is-invalid @enderror" value="{{ old('manufacturer', $medicine?->manufacturer) }}" maxlength="255">
        @error('manufacturer')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">HSN code</label>
        <input name="hsn_code" class="form-control @error('hsn_code') is-invalid @enderror" value="{{ old('hsn_code', $medicine?->hsn_code) }}" maxlength="32">
        @error('hsn_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Pack size</label>
        <input name="pack_size" class="form-control @error('pack_size') is-invalid @enderror" value="{{ old('pack_size', $medicine?->pack_size) }}" maxlength="64">
        @error('pack_size')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Unit</label>
        <input name="unit" class="form-control @error('unit') is-invalid @enderror" value="{{ old('unit', $medicine?->unit) }}" maxlength="50">
        @error('unit')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">GST %</label>
        <input type="number" step="0.01" min="0" max="100" name="gst_percent" class="form-control @error('gst_percent') is-invalid @enderror" value="{{ old('gst_percent', $medicine?->gst_percent) }}">
        @error('gst_percent')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Stock</label>
        <input type="number" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ old('stock', $medicine?->stock ?? 0) }}" min="0">
        @error('stock')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Reorder level</label>
        <input type="number" name="reorder_level" class="form-control @error('reorder_level') is-invalid @enderror" value="{{ old('reorder_level', $medicine?->reorder_level ?? 0) }}" min="0">
        @error('reorder_level')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Price</label>
        <input type="number" step="1" name="price" class="form-control js-amount @error('price') is-invalid @enderror" data-sehat-amount value="{{ old('price', $medicine?->price !== null ? (int) $medicine->price : 0) }}" min="0" placeholder="0">
        @error('price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">MRP</label>
        <input type="number" step="1" name="mrp" class="form-control js-amount @error('mrp') is-invalid @enderror" data-sehat-amount value="{{ old('mrp', $medicine?->mrp !== null ? (int) $medicine->mrp : '') }}" min="0" placeholder="0">
        @error('mrp')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Purchase rate</label>
        <input type="number" step="1" name="purchase_rate" class="form-control js-amount @error('purchase_rate') is-invalid @enderror" data-sehat-amount value="{{ old('purchase_rate', $medicine?->purchase_rate !== null ? (int) $medicine->purchase_rate : '') }}" min="0" placeholder="0">
        @error('purchase_rate')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select js-select2 @error('status') is-invalid @enderror" data-sehat-required data-placeholder="Select status" data-allow-clear="false">
            <option value="active" @selected(old('status', $medicine?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $medicine?->status) === 'inactive')>Inactive</option>
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>
