@extends('layouts.tenant')
@section('title','Change Password')
@section('page_title', 'Change Password')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Change Password</h1>
        <p class="sehat-page-subtitle mb-0">Update your account password</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.password.change.update') }}"
          data-sehat-ajax
          data-sehat-validate
          data-loading-text="Updating…">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label">Current password <span class="text-danger">*</span></label>
            <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" data-sehat-required autocomplete="current-password">
            @error('current_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">New password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" data-sehat-required autocomplete="new-password">
            <div class="form-text">Min 8 chars with upper, lower, number, symbol</div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Confirm password <span class="text-danger">*</span></label>
            <input type="password" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" data-sehat-required autocomplete="new-password">
            @error('password_confirmation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.profile.edit') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update Password</button>
        </div>
    </form>
</div>
@endsection
