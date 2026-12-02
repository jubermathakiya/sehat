@extends('layouts.tenant')
@section('title','Profile')
@section('page_title', 'Profile')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">My Profile</h1>
        <p class="sehat-page-subtitle mb-0">Update your account details</p>
    </div>
    <a href="{{ route('tenant.password.change') }}" class="btn btn-sehat-outline">Change Password</a>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.profile.update') }}"
          data-sehat-ajax
          data-sehat-validate
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">First name <span class="text-danger">*</span></label>
                <input name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $user->first_name) }}" data-sehat-required maxlength="100" autocomplete="given-name">
                @error('first_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Last name <span class="text-danger">*</span></label>
                <input name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $user->last_name) }}" data-sehat-required maxlength="100" autocomplete="family-name">
                @error('last_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input class="form-control" value="{{ $user->email }}" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label">Mobile</label>
                <input name="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile', $user->mobile) }}" maxlength="20" autocomplete="tel">
                @error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Subscription ID</label>
                <input class="form-control" value="{{ $user->subscription_id }}" disabled>
            </div>
        </div>
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.dashboard') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Update Profile</button>
        </div>
    </form>
</div>
@endsection
