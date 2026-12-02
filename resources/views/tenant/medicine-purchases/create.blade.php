@extends('layouts.tenant')
@section('title','Upload Purchase Bill')
@section('page_title', 'Upload Purchase Bill')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Upload Purchase Bill</h1>
        <p class="sehat-page-subtitle mb-0">Upload a supplier invoice to extract purchase details</p>
    </div>
    <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-ghost">Back</a>
</div>

<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medicine-purchases.upload') }}"
          enctype="multipart/form-data"
          data-loading-text="Uploading…">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <label class="form-label">Bill document <span class="text-danger">*</span></label>
                <input type="file"
                       name="document"
                       class="form-control @error('document') is-invalid @enderror"
                       accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                       required>
                @error('document')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="form-text">Accepted: PDF, JPG, JPEG, PNG · Max 10 MB</div>
            </div>
            <div class="col-12">
                <div class="alert sehat-alert sehat-alert-warning mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    If <code>OPENAI_API_KEY</code> is configured, the bill is read automatically.
                    Otherwise enter details manually on the review screen. Stock updates only after you confirm.
                </div>
            </div>
        </div>
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary"><i class="bi bi-upload"></i> Upload &amp; Review</button>
        </div>
    </form>
</div>
@endsection
