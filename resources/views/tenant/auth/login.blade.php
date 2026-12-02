@extends('layouts.auth')

@section('title', 'Clinic Login')

@section('auth_brand')
<div class="sehat-auth-brand">
    <div class="brand-icon"><i class="bi bi-hospital"></i></div>
    <div>
        <h1>Clinic Portal</h1>
        <p class="text-muted small mb-0">Sign in with your clinic credentials</p>
    </div>
</div>
@endsection

@section('content')
<form action="{{ route('tenant.login.submit') }}" method="POST" data-sehat-loading>
    @csrf
    <div class="mb-3">
        <label for="tenant_code" class="sehat-form-label">Clinic / Tenant Code <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text sehat-input-group-text"><i class="bi bi-upc-scan"></i></span>
            <input type="text" name="tenant_code" id="tenant_code" class="form-control sehat-form-control text-uppercase @error('tenant_code') is-invalid @enderror" value="{{ old('tenant_code') }}" data-sehat-required autofocus placeholder="e.g. CLNC01">
        </div>
        @error('tenant_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="email" class="sehat-form-label">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" id="email" class="form-control sehat-form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" data-sehat-required autocomplete="username">
        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password" class="sehat-form-label">Password <span class="text-danger">*</span></label>
        <input type="password" name="password" id="password" class="form-control sehat-form-control @error('password') is-invalid @enderror" data-sehat-required autocomplete="current-password">
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <span class="form-check">
            <input type="checkbox" class="form-check-input" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">Remember me</label>
        </span>
        <a href="{{ route('tenant.password.request') }}" class="small text-sehat-orange text-decoration-none">Forgot password?</a>
    </div>
    <button type="submit" class="btn btn-sehat-primary w-100 py-2" data-loading-text="Signing in…">
        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
    </button>
</form>
@endsection
