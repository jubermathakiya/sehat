@php($customer = $customer ?? null)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="clinic_name">Clinic name <span class="text-danger">*</span></label>
        <input type="text" name="clinic_name" id="clinic_name" class="form-control @error('clinic_name') is-invalid @enderror" value="{{ old('clinic_name', $customer?->clinic_name) }}" data-sehat-required maxlength="255">
        @error('clinic_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="doctor_name">Doctor name <span class="text-danger">*</span></label>
        <input type="text" name="doctor_name" id="doctor_name" class="form-control @error('doctor_name') is-invalid @enderror" value="{{ old('doctor_name', $customer?->doctor_name) }}" data-sehat-required maxlength="255">
        @error('doctor_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $customer?->email) }}" data-sehat-required>
        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="mobile">Mobile</label>
        <input type="text" name="mobile" id="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile', $customer?->mobile) }}">
        @error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="address">Address</label>
        <input type="text" name="address" id="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $customer?->address) }}">
        @error('address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="city">City</label>
        <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $customer?->city) }}">
        @error('city')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="state">State</label>
        <input type="text" name="state" id="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', $customer?->state) }}">
        @error('state')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="country">Country</label>
        <input type="text" name="country" id="country" class="form-control @error('country') is-invalid @enderror" value="{{ old('country', $customer?->country) }}">
        @error('country')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="username">Admin username <span class="text-danger">*</span></label>
        <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $customer?->username) }}" data-sehat-required>
        @error('username')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @unless(!empty($editing))
    <div class="col-md-6">
        <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" data-sehat-required autocomplete="new-password">
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @endunless
    @if(!empty($editing))
    <div class="col-md-6">
        <label class="form-label" for="account_status">Account status <span class="text-danger">*</span></label>
        <select name="account_status" id="account_status" class="form-select js-select2 @error('account_status') is-invalid @enderror" data-sehat-required data-placeholder="Select status" data-allow-clear="false">
            @foreach(['active','inactive','suspended','expired'] as $st)
                <option value="{{ $st }}" @selected(old('account_status', $customer?->account_status)===$st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        @error('account_status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @endif

    <div class="col-md-6">
        <label class="form-label" for="subscription_plan_id">Subscription plan <span class="text-danger">*</span></label>
        <select name="subscription_plan_id" id="subscription_plan_id" class="form-select js-select2 @error('subscription_plan_id') is-invalid @enderror" data-sehat-required data-placeholder="Select plan" data-allow-clear="false">
            <option value="">Select plan</option>
            @foreach($plans ?? [] as $plan)
                <option value="{{ $plan->id }}" @selected(old('subscription_plan_id', $customer?->subscription_plan_id) == $plan->id)>{{ $plan->name }}</option>
            @endforeach
        </select>
        @error('subscription_plan_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="billing_cycle">Billing cycle <span class="text-danger">*</span></label>
        @if(!empty($editing))
            <input type="text" class="form-control" value="{{ ucfirst(str_replace('_', ' ', $customer?->billing_cycle ?? '')) }}" readonly>
        @else
            <select name="billing_cycle" id="billing_cycle" class="form-select js-select2 @error('billing_cycle') is-invalid @enderror" data-sehat-required data-placeholder="Select cycle" data-allow-clear="false">
                @foreach(['trial','monthly','quarterly','half_yearly','yearly'] as $cycle)
                    <option value="{{ $cycle }}" @selected(old('billing_cycle', $customer?->billing_cycle ?? 'monthly') === $cycle)>{{ ucfirst(str_replace('_', ' ', $cycle)) }}</option>
                @endforeach
            </select>
            @error('billing_cycle')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @endif
    </div>

    @unless(!empty($editing))
    <div class="col-md-4">
        <label class="form-label" for="subscription_start_date">Subscription start</label>
        <input type="text" name="subscription_start_date" id="subscription_start_date" class="form-control js-datepicker @error('subscription_start_date') is-invalid @enderror" value="{{ old('subscription_start_date', optional($customer?->subscription_start_date)->format('Y-m-d') ?? now()->toDateString()) }}" data-date-format="Y-m-d" autocomplete="off" placeholder="YYYY-MM-DD">
        @error('subscription_start_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="grace_period_days">Grace period (days)</label>
        <input type="number" min="0" name="grace_period_days" id="grace_period_days" class="form-control @error('grace_period_days') is-invalid @enderror" value="{{ old('grace_period_days', $customer?->grace_period_days ?? 0) }}">
        @error('grace_period_days')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="discount">Discount</label>
        <input type="number" step="0.01" min="0" name="discount" id="discount" class="form-control @error('discount') is-invalid @enderror" value="{{ old('discount', 0) }}">
        @error('discount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @else
    <div class="col-md-6">
        <label class="form-label" for="grace_period_days">Grace period (days)</label>
        <input type="number" min="0" name="grace_period_days" id="grace_period_days" class="form-control @error('grace_period_days') is-invalid @enderror" value="{{ old('grace_period_days', $customer?->grace_period_days ?? 0) }}">
        @error('grace_period_days')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @endunless
</div>
