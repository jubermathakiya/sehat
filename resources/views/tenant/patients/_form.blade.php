@php
    $patient = $patient ?? null;
    $parent = $parent ?? null;
    $parents = $parents ?? collect();
    $contractors = $contractors ?? collect();
    $defaultType = old('patient_type', $patient?->parent_patient_id || $parent ? 'member' : 'parent');
    $selectedCompany = old('company_id', $patient?->company_id ?? $parent?->company_id);
    $selectedContractor = old('contractor_id', $patient?->contractor_id ?? $parent?->contractor_id);
    $selectedParent = old('parent_patient_id', $patient?->parent_patient_id ?? $parent?->id);
    if (old('registration_mode')) {
        $defaultMode = old('registration_mode');
    } elseif ($patient) {
        $defaultMode = $patient->registrationMode();
    } elseif ($parent?->contractor_id || $selectedContractor) {
        $defaultMode = 'contractor';
    } elseif ($parent?->company_id || $selectedCompany) {
        $defaultMode = 'direct';
    } else {
        $defaultMode = 'local';
    }
    $isLocal = $defaultMode === 'local';
    $isCompany = $defaultMode === 'direct';
    $isContractor = $defaultMode === 'contractor';
    $defaultPaymentStatus = old(
        'payment_status',
        $patient?->payment_status ?? \App\Models\Tenant\Patient::defaultPaymentStatusForMode($defaultMode)
    );
    $defaultPaymentType = old('payment_type', $patient?->payment_type);
    if ($defaultPaymentType === null && $defaultPaymentStatus === 'paid' && ! $patient) {
        $defaultPaymentType = 'cash';
    }
    $paymentTypeRequired = $defaultPaymentStatus === 'paid';
    $showMobile = $isLocal || $isCompany || ($isContractor && $defaultType === 'parent');
    $showAddress = $isLocal;
    $showFamily = $isContractor;
    $genderOptions = [
        'male' => 'Male',
        'female' => 'Female',
        'child' => 'Child',
    ];
@endphp
@php
    $nameAutocomplete = ! $patient && ($isCompany || $isContractor);
    $fyStartYear = $financialYear ?? \App\Support\FinancialYear::selected();
    [$fyPeriodStart, $fyPeriodEnd] = \App\Support\FinancialYear::period((int) $fyStartYear);
    $registrationMinDate = $fyPeriodStart->toDateString();
    $registrationMaxDate = now()->lt($fyPeriodEnd) ? now()->toDateString() : $fyPeriodEnd->toDateString();
    if (now()->lt($fyPeriodStart)) {
        $registrationMaxDate = $registrationMinDate;
    }
    $defaultRegistrationRaw = old(
        'registration_date',
        $patient?->registration_date
            ?? (now()->between($fyPeriodStart, $fyPeriodEnd) ? now() : $registrationMaxDate)
    );
    $defaultRegistrationDate = sehat_date_input($defaultRegistrationRaw);
@endphp
<div class="row g-3" data-patient-form
     data-contractors-url="{{ route('tenant.patients.contractors-by-company') }}"
     data-parents-url="{{ route('tenant.patients.search-parents') }}"
     data-patients-url="{{ route('tenant.patients.search') }}"
     data-exclude-id="{{ $patient?->id }}"
     data-name-autocomplete="{{ $patient ? 0 : 1 }}">

    <div class="col-12">
        <div class="sehat-form-section-title">Registration type</div>
        <input type="hidden" name="registration_mode" value="{{ $defaultMode }}" data-patient-registration-mode>
        <div class="sehat-view-toggles mt-2" data-patient-reg-tabs role="tablist" aria-label="Patient registration type">
            <button type="button"
                    class="btn sehat-view-toggle {{ $defaultMode === 'local' ? 'is-active' : '' }}"
                    data-patient-reg-tab="local"
                    role="tab"
                    aria-selected="{{ $defaultMode === 'local' ? 'true' : 'false' }}">
                <i class="bi bi-person"></i> Local Patient
            </button>
            <button type="button"
                    class="btn sehat-view-toggle {{ $defaultMode === 'direct' ? 'is-active' : '' }}"
                    data-patient-reg-tab="direct"
                    role="tab"
                    aria-selected="{{ $defaultMode === 'direct' ? 'true' : 'false' }}">
                <i class="bi bi-buildings"></i> Company Patient
            </button>
            <button type="button"
                    class="btn sehat-view-toggle {{ $defaultMode === 'contractor' ? 'is-active' : '' }}"
                    data-patient-reg-tab="contractor"
                    role="tab"
                    aria-selected="{{ $defaultMode === 'contractor' ? 'true' : 'false' }}">
                <i class="bi bi-person-badge"></i> Company + Contractor Patient
            </button>
        </div>
    </div>

    <div class="col-12" data-patient-company-section @if($isLocal) hidden @endif>
        <div class="sehat-form-section-title" data-patient-company-section-title>
            {{ $isContractor ? 'Company & contractor' : 'Company assignment' }}
        </div>
    </div>

    <div class="col-md-3" data-patient-company-wrap @if($isLocal) hidden @endif>
        <label class="form-label">Company <span class="text-danger" data-patient-company-required @if($isLocal) hidden @endif>*</span></label>
        <select name="company_id"
                class="form-select js-select2 @error('company_id') is-invalid @enderror"
                @unless($isLocal) data-sehat-required @endunless
                data-placeholder="Select company"
                data-allow-clear="false"
                data-patient-company>
            <option value="">Select company</option>
            @foreach($companies as $company)
                <option value="{{ $company->id }}" @selected((string) $selectedCompany === (string) $company->id)>{{ $company->name }}</option>
            @endforeach
        </select>
        @error('company_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3" data-patient-contractor-wrap @unless($isContractor) hidden @endunless>
        <label class="form-label">Contractor <span class="text-danger" data-patient-contractor-required @unless($isContractor) hidden @endunless>*</span></label>
        <select name="contractor_id"
                class="form-select js-select2 @error('contractor_id') is-invalid @enderror"
                data-placeholder="Select contractor"
                data-allow-clear="true"
                data-patient-contractor
                @if($isContractor) data-sehat-required @endif>
            <option value="">Select contractor</option>
            @foreach($contractors as $contractor)
                <option value="{{ $contractor->id }}" @selected((string) $selectedContractor === (string) $contractor->id)>
                    {{ $contractor->name }} ({{ $contractor->contractor_code }})
                </option>
            @endforeach
        </select>
        @error('contractor_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <div class="sehat-form-section-title">Patient details</div>
    </div>

    <div class="col-md-3" data-patient-name-wrap>
        <label class="form-label">Patient name <span class="text-danger">*</span></label>
        <input name="name"
               class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $patient?->name) }}"
               data-sehat-required
               data-patient-name-input
               maxlength="50"
               autocomplete="{{ $nameAutocomplete ? 'off' : 'name' }}"
               @if($nameAutocomplete) hidden @endif>
        @unless($patient)
            <select class="form-select @error('name') is-invalid @enderror"
                    data-patient-name-select
                    data-placeholder="Search or type patient name"
                    data-allow-clear="true"
                    @unless($nameAutocomplete) hidden @endunless>
                @if(old('name'))
                    <option value="{{ old('name') }}" selected>{{ old('name') }}</option>
                @endif
            </select>
            <div class="form-text" data-patient-name-hint @unless($nameAutocomplete) hidden @endunless>
                Search an existing name or type a new one. Saving always creates a new record.
            </div>
        @endunless
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    @unless($isContractor)
        <div class="col-md-3" data-patient-mobile-wrap @unless($showMobile) hidden @endunless>
            <label class="form-label">
                Mobile
                <span class="text-danger" data-patient-mobile-required hidden>*</span>
            </label>
            <input name="mobile"
                   class="form-control @error('mobile') is-invalid @enderror"
                   value="{{ old('mobile', $patient?->mobile) }}"
                   maxlength="10"
                   inputmode="numeric"
                   pattern="[0-9]{1,10}"
                   data-pattern-message="Enter digits only (max 10)."
                   data-patient-mobile
                   autocomplete="tel">
            @error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    @endunless

    <div class="col-md-3">
        <label class="form-label">Date <span class="text-danger">*</span></label>
        <input type="text"
               name="registration_date"
               class="form-control js-datepicker @error('registration_date') is-invalid @enderror"
               value="{{ $defaultRegistrationDate }}"
               data-sehat-required
               data-min-date="{{ $registrationMinDate }}"
               data-max-date="{{ $registrationMaxDate }}"
               data-patient-registration-date
               autocomplete="off"
               placeholder="DD-MM-YYYY">
        @error('registration_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Charges <span class="text-danger">*</span></label>
        <input type="text"
               name="charges"
               class="form-control @error('charges') is-invalid @enderror"
               value="{{ old('charges', $patient?->charges !== null ? (int) $patient->charges : '') }}"
               inputmode="numeric"
               maxlength="5"
               pattern="[0-9]{1,5}"
               data-pattern-message="Enter digits only (max 5)."
               data-patient-charges
               data-sehat-required
               autocomplete="off">
        @error('charges')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Payment status <span class="text-danger">*</span></label>
        <select name="payment_status"
                class="form-select js-select2 @error('payment_status') is-invalid @enderror"
                data-placeholder="Select payment status"
                data-allow-clear="false"
                data-patient-payment-status
                data-sehat-required>
            @foreach(\App\Models\Tenant\Patient::PAYMENT_STATUSES as $value => $label)
                <option value="{{ $value }}" @selected($defaultPaymentStatus === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('payment_status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">
            Payment type
            <span class="text-danger" data-patient-payment-type-required @unless($paymentTypeRequired) hidden @endunless>*</span>
        </label>
        <select name="payment_type"
                class="form-select js-select2 @error('payment_type') is-invalid @enderror"
                data-placeholder="Select payment type"
                data-allow-clear="true"
                data-patient-payment-type
                @if($paymentTypeRequired) data-sehat-required @endif>
            <option value="">Select payment type</option>
            @foreach(\App\Models\Tenant\Patient::PAYMENT_TYPES as $value => $label)
                <option value="{{ $value }}" @selected($defaultPaymentType === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('payment_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Gender</label>
        <select name="gender" class="form-select js-select2 @error('gender') is-invalid @enderror" data-placeholder="Select gender" data-allow-clear="true">
            <option value="">—</option>
            @foreach($genderOptions as $value => $label)
                <option value="{{ $value }}" @selected(old('gender', $patient?->gender) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('gender')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3" data-patient-address-wrap @unless($showAddress) hidden @endunless>
        <label class="form-label">Address</label>
        <input type="text"
               name="address"
               class="form-control @error('address') is-invalid @enderror"
               value="{{ old('address', $patient?->address) }}"
               maxlength="255"
               data-patient-address
               autocomplete="street-address">
        @error('address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Note</label>
        <input name="notes" class="form-control @error('notes') is-invalid @enderror" value="{{ old('notes', $patient?->notes) }}" maxlength="255">
        @error('notes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-12" data-patient-family-section @unless($showFamily) hidden @endunless>
        <div class="sehat-form-section-title">Family hierarchy</div>
    </div>

    <div class="col-md-3" data-patient-family-wrap @unless($showFamily) hidden @endunless>
        <label class="form-label">Patient type <span class="text-danger">*</span></label>
        <select name="patient_type"
                class="form-select js-select2 @error('patient_type') is-invalid @enderror"
                @if($isContractor) data-sehat-required @endif
                data-placeholder="Select type"
                data-allow-clear="false"
                data-patient-type>
            <option value="parent" @selected($defaultType === 'parent')>Parent / Head of Family</option>
            <option value="member" @selected($defaultType === 'member')>Family Member</option>
        </select>
        @error('patient_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    @if($isContractor)
        <div class="col-md-3" data-patient-mobile-wrap @unless($showMobile) hidden @endunless>
            <label class="form-label">
                Mobile
                <span class="text-danger" data-patient-mobile-required @unless($defaultType === 'parent') hidden @endunless>*</span>
            </label>
            <input name="mobile"
                   class="form-control @error('mobile') is-invalid @enderror"
                   value="{{ old('mobile', $patient?->mobile) }}"
                   maxlength="10"
                   inputmode="numeric"
                   pattern="[0-9]{1,10}"
                   data-pattern-message="Enter digits only (max 10)."
                   data-patient-mobile
                   @if($defaultType === 'parent') data-sehat-required @endif
                   autocomplete="tel">
            @error('mobile')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    @endif

    <div class="col-md-3" data-family-parent-wrap @unless($showFamily && $defaultType === 'member') hidden @endunless>
        <label class="form-label">Parent patient <span class="text-danger">*</span></label>
        <select name="parent_patient_id"
                class="form-select js-select2 @error('parent_patient_id') is-invalid @enderror"
                data-placeholder="Search / select parent"
                data-allow-clear="true"
                data-patient-parent
                @if($showFamily && $defaultType === 'member') data-sehat-required @endif>
            <option value="">Select parent</option>
            @foreach($parents as $p)
                <option value="{{ $p->id }}"
                        data-contractor="{{ $p->contractor_id }}"
                        @selected((string) $selectedParent === (string) $p->id)>
                    {{ $p->name }}@if($p->mobile) ({{ $p->mobile }})@endif
                </option>
            @endforeach
        </select>
        @error('parent_patient_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3" data-family-relation-wrap @unless($showFamily && $defaultType === 'member') hidden @endunless>
        <label class="form-label">Relationship with parent</label>
        <select name="family_relation"
                class="form-select js-select2 @error('family_relation') is-invalid @enderror"
                data-placeholder="Select relationship"
                data-allow-clear="true"
                data-patient-relation>
            <option value="">Select relationship</option>
            @foreach(\App\Models\Tenant\Patient::RELATIONS as $value => $label)
                <option value="{{ $value }}" @selected(old('family_relation', $patient?->family_relation) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('family_relation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>
