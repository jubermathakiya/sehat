@extends('layouts.tenant')
@section('title', 'Record payment')
@section('page_title', 'Record payment')
@section('content')
@php
    $source = old('source_type', $prefill['source_type'] ?? 'patient');
    $paymentMethod = old('payment_method', $prefill['payment_method'] ?? 'bulk');
@endphp
<div class="sehat-card">
    <div class="sehat-list-toolbar mb-3">
        <div class="sehat-list-heading">
            <h1 class="page-title">Record payment</h1>
            <p class="sehat-page-subtitle mb-0">Capture incoming receipts and allocate them to patient accounts</p>
        </div>
        <a href="{{ route('tenant.payments.index') }}" class="btn btn-sehat-ghost">Back</a>
    </div>

    <form method="POST"
          action="{{ route('tenant.payments.store') }}"
          id="paymentForm"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.payments.index') }}"
          data-loading-text="Saving…">
        @csrf
        <style>
            #paymentForm .payment-field > .form-control,
            #paymentForm .payment-field > .form-select,
            #paymentForm .payment-field > .select2-container {
                width: 100% !important;
                max-width: 100%;
            }
            #paymentForm .payment-field > .form-control,
            #paymentForm .payment-field > .form-select {
                min-height: var(--sehat-control-h, 42px);
            }

            /* Amount input group: ₹ + value on one line */
            #paymentForm .sehat-amount-group {
                display: flex !important;
                flex-wrap: nowrap !important;
                align-items: stretch;
                width: 100%;
            }
            #paymentForm .sehat-amount-group .input-group-text {
                display: flex;
                align-items: center;
                justify-content: center;
                flex: 0 0 auto;
                width: auto;
                min-width: 2.5rem;
                background: #F4F7FB;
                border: 1.5px solid var(--sehat-border, #e2e8f0);
                border-right: 0;
                border-radius: var(--sehat-radius-sm, 8px) 0 0 var(--sehat-radius-sm, 8px);
                color: #0B1F3A;
                font-weight: 700;
                font-size: 0.95rem;
                padding: 0 0.75rem;
            }
            #paymentForm .sehat-amount-group .form-control,
            #paymentForm .sehat-amount-group .allocation-amount {
                flex: 1 1 auto !important;
                width: 1% !important;
                min-width: 0 !important;
                max-width: none !important;
                border-left: 0;
                border-radius: 0 var(--sehat-radius-sm, 8px) var(--sehat-radius-sm, 8px) 0;
                font-variant-numeric: tabular-nums;
                text-align: right;
            }
            #paymentForm .sehat-amount-group:focus-within .input-group-text,
            #paymentForm .sehat-amount-group:focus-within .form-control {
                border-color: var(--sehat-orange, #F97316);
                box-shadow: none;
            }
            #paymentForm .payment-amount-wrap .form-control {
                min-height: var(--sehat-control-h, 42px);
            }
            #paymentForm #allocationTable .allocation-amount-wrap {
                min-width: 150px;
                max-width: 190px;
                margin-left: auto;
            }
            #paymentForm #allocationTable .allocation-amount-wrap .input-group-text {
                min-width: 2.1rem;
                font-size: 0.85rem;
                padding: 0 0.55rem;
            }
            #paymentForm #allocationTable .allocation-amount {
                min-height: 34px;
                height: 34px;
                padding-top: 0.25rem;
                padding-bottom: 0.25rem;
            }
            #paymentForm #allocationTable td {
                overflow: hidden;
                vertical-align: middle;
            }
            #paymentForm #allocationTable .allocation-amount-wrap.is-invalid .input-group-text,
            #paymentForm #allocationTable .allocation-amount-wrap.is-invalid .form-control,
            #paymentForm #allocationTable .allocation-amount.is-invalid {
                border-color: #dc2626;
            }
            #paymentForm #allocationTable .invalid-feedback {
                display: none !important;
            }

            /* Hide number spinners on amount fields */
            #paymentForm input[type="number"].amount-input::-webkit-outer-spin-button,
            #paymentForm input[type="number"].amount-input::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }
            #paymentForm input[type="number"].amount-input {
                -moz-appearance: textfield;
                appearance: textfield;
            }
            #paymentForm .payment-type-box {
                border: 1px solid var(--sehat-border, #e2e8f0);
                border-radius: 8px;
                padding: 0.85rem 1rem;
                background: #fff;
                height: 100%;
            }
            #paymentForm .allocation-summary {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 0.75rem;
                margin-bottom: 0.85rem;
                padding: 0.85rem 1rem;
                border: 1px solid var(--sehat-border, #e2e8f0);
                border-radius: 8px;
                background: linear-gradient(180deg, #F8FAFC 0%, #fff 100%);
            }
            #paymentForm .allocation-summary-item {
                min-width: 0;
            }
            #paymentForm .allocation-summary-label {
                display: block;
                font-size: 0.75rem;
                letter-spacing: 0.02em;
                text-transform: uppercase;
                color: #64748b;
                margin-bottom: 0.2rem;
            }
            #paymentForm .allocation-summary-value {
                display: block;
                font-size: 1.05rem;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
                color: #0B1F3A;
                line-height: 1.2;
            }
            #paymentForm .allocation-summary-value.is-warn {
                color: #b45309;
            }
            #paymentForm .allocation-summary-value.is-danger {
                color: #dc2626;
            }
            #paymentForm .allocation-summary-value.is-ok {
                color: #15803d;
            }
            @media (max-width: 767.98px) {
                #paymentForm .allocation-summary {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }
        </style>

        <div class="row g-3 align-items-start" id="paymentFieldsGrid">
            {{-- Row 1 --}}
            <div class="col-12 col-md-4 payment-field">
                <label class="form-label">Payment date <span class="text-danger">*</span></label>
                <input type="text" name="payment_date" class="form-control js-datepicker w-100" value="{{ sehat_date_input(old('payment_date', now())) }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
            </div>
            <div class="col-12 col-md-4 payment-field">
                <label class="form-label">Source <span class="text-danger">*</span></label>
                <select name="source_type" id="paymentSourceType" class="form-select js-select2 w-100" data-sehat-required data-placeholder="Select source" data-allow-clear="false">
                    @foreach(\App\Models\Tenant\Payment::SOURCE_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected($source === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 payment-field">
                <label class="form-label">Payment mode <span class="text-danger">*</span></label>
                <select name="payment_mode" class="form-select js-select2 w-100" data-sehat-required data-placeholder="Select mode" data-allow-clear="false">
                    @foreach(\App\Models\Tenant\Payment::PAYMENT_MODES as $value => $label)
                        <option value="{{ $value }}" @selected(old('payment_mode', 'cash') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Payment type --}}
            <div class="col-12 payment-source-field payment-field" data-sources="company contractor" id="paymentMethodWrap">
                <div class="payment-type-box">
                    <label class="form-label d-block mb-2">Payment type <span class="text-danger">*</span></label>
                    <div class="d-flex flex-wrap gap-4" role="radiogroup" aria-label="Payment type">
                        <div class="form-check mb-0">
                            <input class="form-check-input"
                                   type="radio"
                                   name="payment_method"
                                   id="paymentMethodIndividual"
                                   value="individual"
                                   @checked($paymentMethod === 'individual')>
                            <label class="form-check-label" for="paymentMethodIndividual">Individual patient</label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input"
                                   type="radio"
                                   name="payment_method"
                                   id="paymentMethodBulk"
                                   value="bulk"
                                   @checked($paymentMethod === 'bulk' || ! in_array($paymentMethod, ['individual', 'month_wise'], true))>
                            <label class="form-check-label" for="paymentMethodBulk">Consolidated (bulk)</label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input"
                                   type="radio"
                                   name="payment_method"
                                   id="paymentMethodMonthWise"
                                   value="month_wise"
                                   @checked($paymentMethod === 'month_wise')>
                            <label class="form-check-label" for="paymentMethodMonthWise">Month wise</label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Row: company / contractor / patient / payer --}}
            <div class="col-12 col-md-4 payment-field payment-source-field" data-sources="company contractor">
                <label class="form-label">Company <span class="text-danger">*</span></label>
                <select name="company_id" id="paymentCompanyId" class="form-select js-select2 w-100" data-placeholder="Select company" data-allow-clear="true">
                    <option value="">Select company</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) old('company_id', $prefill['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4 payment-field payment-source-field" data-sources="contractor">
                <label class="form-label">Contractor <span class="text-danger">*</span></label>
                <select name="contractor_id" id="paymentContractorId" class="form-select w-100" data-placeholder="Select contractor" data-allow-clear="true">
                    <option value="">Select contractor</option>
                    @foreach($contractors as $contractor)
                        <option value="{{ $contractor->id }}" @selected((string) old('contractor_id', $prefill['contractor_id'] ?? '') === (string) $contractor->id)>
                            {{ $contractor->name }} ({{ $contractor->contractor_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4 payment-field payment-source-field" data-sources="company contractor" id="coverageMonthWrap">
                <label class="form-label">Clear for month <span class="text-danger">*</span></label>
                <select name="coverage_month" id="paymentCoverageMonth" class="form-select w-100" data-placeholder="Select month" data-allow-clear="true">
                    <option value="">Select month</option>
                </select>
            </div>

            <div class="col-12 col-md-4 payment-field" id="patientFieldWrap">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <select name="patient_id" id="paymentPatientId" class="form-select w-100" data-placeholder="Select patient" data-allow-clear="true" data-sehat-required>
                    <option value="">Select patient</option>
                    @if($prefillPatient)
                        <option value="{{ $prefillPatient->id }}" selected>
                            {{ $prefillPatient->name }}{{ $prefillPatient->address ? ' — '.$prefillPatient->address : '' }}
                        </option>
                    @endif
                </select>
            </div>

            <div class="col-12 col-md-4 payment-field payment-source-field" data-sources="other">
                <label class="form-label">Payer name <span class="text-danger">*</span></label>
                <input type="text" name="payer_name" class="form-control w-100" value="{{ old('payer_name') }}" maxlength="150" placeholder="Who paid?">
            </div>

            {{-- Same row group: amount + notes (3-col with patient/company fields above) --}}
            <div class="col-12 col-md-4 payment-field">
                <label class="form-label">Amount <span class="text-danger">*</span></label>
                <div class="input-group sehat-amount-group payment-amount-wrap">
                    <span class="input-group-text">₹</span>
                    <input type="number" step="1" min="1" name="amount" id="paymentAmount" class="form-control amount-input js-amount" value="{{ old('amount', $prefillPatient?->outstanding_balance !== null ? (int) $prefillPatient->outstanding_balance : '') }}" data-sehat-amount data-sehat-required placeholder="0">
                </div>
            </div>

            <div class="col-12 col-md-4 payment-field">
                <label class="form-label">Notes</label>
                <input name="notes" class="form-control w-100" value="{{ old('notes') }}" maxlength="1000" placeholder="Optional notes">
            </div>
        </div>

        <div class="mt-4" id="allocationPanel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Allocate to patients</h2>
                <button type="button" class="btn btn-sehat-ghost btn-sm" id="loadOutstandingBtn">Load outstanding</button>
            </div>
            <div class="allocation-summary" id="allocationSummary" aria-live="polite">
                <div class="allocation-summary-item">
                    <span class="allocation-summary-label">Outstanding</span>
                    <span class="allocation-summary-value" id="summaryOutstanding">₹0</span>
                </div>
                <div class="allocation-summary-item">
                    <span class="allocation-summary-label">You are paying</span>
                    <span class="allocation-summary-value" id="summaryPaying">₹0</span>
                </div>
                <div class="allocation-summary-item">
                    <span class="allocation-summary-label">Allocated</span>
                    <span class="allocation-summary-value" id="summaryAllocated">₹0</span>
                </div>
                <div class="allocation-summary-item">
                    <span class="allocation-summary-label">Remaining due</span>
                    <span class="allocation-summary-value" id="summaryRemainingDue">₹0</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table sehat-table mb-0" id="allocationTable">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th class="text-end">Outstanding</th>
                            <th class="text-end" style="width:180px">Amount</th>
                        </tr>
                    </thead>
                    <tbody id="allocationBody">
                        <tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Load outstanding patients to allocate.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sehat-form-actions mt-4">
            <a href="{{ route('tenant.payments.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save payment</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const sourceSelect = document.getElementById('paymentSourceType');
    const amountInput = document.getElementById('paymentAmount');
    const body = document.getElementById('allocationBody');
    const summaryOutstandingEl = document.getElementById('summaryOutstanding');
    const summaryPayingEl = document.getElementById('summaryPaying');
    const summaryAllocatedEl = document.getElementById('summaryAllocated');
    const summaryRemainingDueEl = document.getElementById('summaryRemainingDue');
    const loadBtn = document.getElementById('loadOutstandingBtn');
    const patientSelect = document.getElementById('paymentPatientId');
    const patientWrap = document.getElementById('patientFieldWrap');
    const companySelect = document.getElementById('paymentCompanyId');
    const contractorSelect = document.getElementById('paymentContractorId');
    const coverageMonthSelect = document.getElementById('paymentCoverageMonth');
    const coverageMonthWrap = document.getElementById('coverageMonthWrap');
    const methodRadios = () => Array.from(document.querySelectorAll('input[name="payment_method"]'));
    const allocationPanel = document.getElementById('allocationPanel');
    const outstandingUrl = @json(route('tenant.payments.outstanding-patients'));
    const monthOptionsUrl = @json(route('tenant.payments.month-options'));
    const contractorsUrl = @json(route('tenant.patients.contractors-by-company'));
    const prefillCoverageMonth = @json(old('coverage_month', $prefill['coverage_month'] ?? null));
    const hasJquery = window.jQuery && jQuery.fn.select2;

    function currentSource() {
        return sourceSelect?.value || 'patient';
    }

    function selectedMethodValue() {
        const checked = document.querySelector('input[name="payment_method"]:checked');
        const value = checked?.value || 'bulk';
        if (value === 'individual' || value === 'month_wise') {
            return value;
        }
        return 'bulk';
    }

    function currentMethod() {
        const source = currentSource();
        if (source === 'company' || source === 'contractor') {
            return selectedMethodValue();
        }
        return source === 'patient' ? 'individual' : 'bulk';
    }

    function isOrgAllocationMethod(method) {
        return method === 'bulk' || method === 'month_wise';
    }

    function formatMoney(n) {
        return '₹' + Math.round(Number(n || 0)).toLocaleString('en-IN', { maximumFractionDigits: 0 });
    }

    function destroySelect2(el) {
        if (!hasJquery || !el) return;
        const $el = jQuery(el);
        if ($el.hasClass('select2-hidden-accessible')) {
            try { $el.select2('destroy'); } catch (e) { /* ignore */ }
        }
    }

    function initBasicSelect2(el, placeholder) {
        if (!hasJquery || !el) return;
        destroySelect2(el);
        el.disabled = false;
        jQuery(el).select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: placeholder || 'Select',
            dropdownParent: jQuery(document.body),
        });
        refreshSelect2Widths();
    }

    function setPaymentMethod(method) {
        let value = 'bulk';
        if (method === 'individual') value = 'individual';
        if (method === 'month_wise') value = 'month_wise';
        methodRadios().forEach((radio) => {
            radio.checked = radio.value === value;
        });
        syncUi();
    }

    function refillContractorOptions(rows, keepSelected) {
        if (!contractorSelect) return;
        const keep = keepSelected ? String(contractorSelect.value || '') : '';
        destroySelect2(contractorSelect);
        contractorSelect.innerHTML = '<option value="">Select contractor</option>';
        (rows || []).forEach((row) => {
            const opt = document.createElement('option');
            opt.value = row.id;
            opt.textContent = row.name + (row.contractor_code ? ' (' + row.contractor_code + ')' : '');
            if (keep && String(row.id) === keep) opt.selected = true;
            contractorSelect.appendChild(opt);
        });
        contractorSelect.disabled = false;
        initBasicSelect2(contractorSelect, 'Select contractor');
    }

    async function loadContractorsForCompany(companyId, keepSelected) {
        if (!contractorSelect) return;
        if (!companyId) {
            refillContractorOptions([], false);
            return;
        }
        try {
            const res = await fetch(contractorsUrl + '?company_id=' + encodeURIComponent(companyId), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const json = await res.json();
            refillContractorOptions(json.data || [], keepSelected);
        } catch (e) {
            refillContractorOptions([], false);
        }
    }

    function refillCoverageMonthOptions(rows, keepSelected) {
        if (!coverageMonthSelect) return;
        let keep = keepSelected ? String(coverageMonthSelect.value || '') : '';
        if (!keep && prefillCoverageMonth) keep = String(prefillCoverageMonth);
        destroySelect2(coverageMonthSelect);
        coverageMonthSelect.innerHTML = '<option value="">Select month</option>';
        let matched = false;
        (rows || []).forEach((row) => {
            const opt = document.createElement('option');
            opt.value = row.value;
            opt.textContent = row.label;
            if (keep && String(row.value) === keep) {
                opt.selected = true;
                matched = true;
            }
            coverageMonthSelect.appendChild(opt);
        });
        if (keep && !matched) {
            const opt = document.createElement('option');
            opt.value = keep;
            opt.textContent = keep;
            opt.selected = true;
            coverageMonthSelect.appendChild(opt);
        }
        initBasicSelect2(coverageMonthSelect, 'Select month');
        if (keep && coverageMonthSelect.value) {
            // Auto-load patients for preselected month.
            window.setTimeout(() => {
                if (currentMethod() === 'month_wise') loadOutstanding();
            }, 0);
        }
    }

    async function loadCoverageMonths(keepSelected) {
        const source = currentSource();
        const method = currentMethod();
        if ((source !== 'company' && source !== 'contractor') || method !== 'month_wise') {
            refillCoverageMonthOptions([]);
            return;
        }
        if (!companySelect?.value) {
            refillCoverageMonthOptions([]);
            return;
        }
        if (source === 'contractor' && !contractorSelect?.value) {
            refillCoverageMonthOptions([]);
            return;
        }

        const params = new URLSearchParams({
            source_type: source,
            company_id: companySelect.value,
        });
        if (source === 'contractor' && contractorSelect?.value) {
            params.set('contractor_id', contractorSelect.value);
        }

        try {
            const res = await fetch(monthOptionsUrl + '?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const json = await res.json();
            refillCoverageMonthOptions(json.data || [], keepSelected);
        } catch (e) {
            refillCoverageMonthOptions([]);
        }
    }

    function syncUi() {
        const source = currentSource();
        const method = currentMethod();

        document.querySelectorAll('.payment-source-field').forEach((el) => {
            const sources = (el.getAttribute('data-sources') || '').split(/\s+/);
            el.classList.toggle('d-none', !sources.includes(source));
        });

        const showPatient = source === 'patient' || ((source === 'company' || source === 'contractor') && method === 'individual');
        const showAllocation = (source === 'company' || source === 'contractor') && isOrgAllocationMethod(method);
        const showMonth = (source === 'company' || source === 'contractor') && method === 'month_wise';

        if (patientWrap) patientWrap.classList.toggle('d-none', !showPatient);
        if (allocationPanel) allocationPanel.classList.toggle('d-none', !showAllocation);
        if (coverageMonthWrap) coverageMonthWrap.classList.toggle('d-none', !showMonth);

        if (coverageMonthSelect) {
            coverageMonthSelect.disabled = !showMonth;
            if (!showMonth) {
                refillCoverageMonthOptions([]);
            }
            if (hasJquery) jQuery(coverageMonthSelect).prop('disabled', !showMonth);
        }

        if (patientSelect) {
            patientSelect.disabled = !showPatient;
            if (showPatient) {
                patientSelect.setAttribute('data-sehat-required', 'data-sehat-required');
            } else {
                patientSelect.removeAttribute('data-sehat-required');
                if (window.SehatUI && typeof SehatUI.clearFieldError === 'function') {
                    SehatUI.clearFieldError(jQuery(patientSelect));
                }
            }
            if (hasJquery) jQuery(patientSelect).prop('disabled', !showPatient);
        }
        if (companySelect) {
            const on = source === 'company' || source === 'contractor';
            companySelect.disabled = !on;
            if (on) {
                companySelect.setAttribute('data-sehat-required', 'data-sehat-required');
            } else {
                companySelect.removeAttribute('data-sehat-required');
            }
            if (hasJquery) jQuery(companySelect).prop('disabled', !on);
        }
        if (contractorSelect) {
            const on = source === 'contractor';
            contractorSelect.disabled = !on;
            if (on) {
                contractorSelect.setAttribute('data-sehat-required', 'data-sehat-required');
            } else {
                contractorSelect.removeAttribute('data-sehat-required');
            }
            if (hasJquery) jQuery(contractorSelect).prop('disabled', !on);
        }
        if (coverageMonthSelect) {
            if (showMonth) {
                coverageMonthSelect.setAttribute('data-sehat-required', 'data-sehat-required');
            } else {
                coverageMonthSelect.removeAttribute('data-sehat-required');
            }
        }

        if (showPatient) {
            initPatientSelect();
        }

        refreshSelect2Widths();
    }

    function refreshSelect2Widths() {
        if (!hasJquery) return;
        window.setTimeout(function () {
            jQuery('#paymentForm select').each(function () {
                const $el = jQuery(this);
                if (!$el.hasClass('select2-hidden-accessible')) return;
                $el.next('.select2-container').css('width', '100%');
            });
        }, 0);
    }

    function asInt(n) {
        return Math.max(0, Math.round(Number(n) || 0));
    }

    function paymentAmountValue() {
        return asInt(amountInput?.value || '0');
    }

    function allocationInputs() {
        return Array.from(body.querySelectorAll('.allocation-amount'));
    }

    function allocationSum() {
        return allocationInputs().reduce((sum, input) => sum + asInt(input.value || '0'), 0);
    }

    function rowDue(input) {
        return Math.max(0, asInt(input.getAttribute('max') || '0'));
    }

    function outstandingTotal() {
        return allocationInputs().reduce((sum, input) => sum + rowDue(input), 0);
    }

    function setSummaryValue(el, value, tone) {
        if (!el) return;
        el.textContent = formatMoney(value);
        el.classList.remove('is-warn', 'is-danger', 'is-ok');
        if (tone) el.classList.add(tone);
    }

    function recalcAllocated() {
        const outstanding = outstandingTotal();
        const pay = paymentAmountValue();
        const allocated = allocationSum();
        const remainingDue = Math.max(0, outstanding - allocated);
        const unallocatedPay = Math.max(0, pay - allocated);

        setSummaryValue(summaryOutstandingEl, outstanding);
        setSummaryValue(summaryPayingEl, pay);
        setSummaryValue(
            summaryAllocatedEl,
            allocated,
            allocated > pay ? 'is-danger' : (allocated === pay && pay > 0 ? 'is-ok' : (unallocatedPay > 0 ? 'is-warn' : null))
        );
        setSummaryValue(
            summaryRemainingDueEl,
            remainingDue,
            remainingDue > 0 ? 'is-warn' : (outstanding > 0 ? 'is-ok' : null)
        );
    }

    /**
     * Sequential recovery: fully cover each patient in order up to their
     * outstanding, then apply any leftover as a partial on the next patient.
     * Never splits the payment equally across rows.
     */
    function redistributeAllocationsToAmount(targetAmount) {
        const inputs = allocationInputs();
        if (!inputs.length) return;

        let remaining = Math.max(0, asInt(targetAmount));

        inputs.forEach((input) => {
            const due = rowDue(input);
            if (remaining <= 0 || due <= 0) {
                input.value = '';
                return;
            }

            const allocated = Math.min(due, remaining);
            input.value = allocated > 0 ? String(allocated) : '';
            remaining -= allocated;
        });

        recalcAllocated();
    }

    function clampAllocationInput(input, showToast) {
        const due = rowDue(input);
        let val = asInt(input.value || '0');
        if (val < 0) val = 0;
        if (val > due) val = due;

        const pay = paymentAmountValue();
        const others = allocationInputs()
            .filter((el) => el !== input)
            .reduce((sum, el) => sum + asInt(el.value || '0'), 0);
        const maxAllowed = Math.max(0, pay - others);

        if (val > maxAllowed) {
            val = maxAllowed;
            if (showToast && window.SehatUI && typeof SehatUI.toast === 'function') {
                SehatUI.toast('error', 'Allocated amount cannot exceed the payment amount.');
            }
        }

        input.value = val > 0 ? String(val) : '';
        recalcAllocated();
    }

    function onPaymentAmountChanged() {
        const isBulkOrg = isOrgAllocationMethod(currentMethod())
            && (currentSource() === 'company' || currentSource() === 'contractor');
        if (!isBulkOrg) {
            recalcAllocated();
            return;
        }

        // Always rebuild sequential allocations from the current payment amount
        // (covers typing 2 → 20 → 200 → 2000 without leaving a stuck partial split).
        redistributeAllocationsToAmount(paymentAmountValue());
    }

    function bindAllocationInputs() {
        allocationInputs().forEach((input) => {
            input.addEventListener('input', function () {
                clampAllocationInput(this, false);
            });
            input.addEventListener('change', function () {
                clampAllocationInput(this, true);
            });
        });
    }

    function renderRows(rows, totalOutstanding) {
        if (!rows.length) {
            body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">No outstanding patients found.</td></tr>';
            if (isOrgAllocationMethod(currentMethod()) && (currentSource() === 'company' || currentSource() === 'contractor')) {
                amountInput.value = '';
            }
            recalcAllocated();
            return;
        }

        const source = currentSource();
        const method = currentMethod();
        const isBulkOrg = isOrgAllocationMethod(method) && (source === 'company' || source === 'contractor');
        const autoPrefill = method === 'individual' || isBulkOrg;

        let rowsTotal = 0;
        body.innerHTML = rows.map((row, index) => {
            const due = asInt(row.outstanding_balance || 0);
            rowsTotal += due;
            const prefill = autoPrefill ? due : 0;
            return `
                <tr>
                    <td>
                        <input type="hidden" name="allocations[${index}][patient_id]" value="${row.id}">
                        <strong>${row.name}</strong>
                        <div class="small text-muted">${row.patient_code || ''}${row.mobile ? ' · ' + row.mobile : ''}</div>
                    </td>
                    <td class="text-end">${formatMoney(due)}</td>
                    <td class="text-end">
                        <div class="input-group input-group-sm sehat-amount-group allocation-amount-wrap">
                            <span class="input-group-text">₹</span>
                            <input type="number" step="1" min="0" max="${due}" name="allocations[${index}][amount]" class="form-control form-control-sm allocation-amount amount-input js-amount" data-sehat-amount data-sehat-no-inline-error value="${prefill ? prefill : ''}" placeholder="0">
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        bindAllocationInputs();
        if (window.SehatUI && typeof SehatUI.bindAmountFields === 'function') {
            SehatUI.bindAmountFields(body);
        }
        recalcAllocated();

        if (isBulkOrg) {
            const total = asInt(totalOutstanding != null ? totalOutstanding : rowsTotal);
            amountInput.value = String(total);
            redistributeAllocationsToAmount(total);
        } else if (method === 'individual' && rows[0]) {
            amountInput.value = String(asInt(rows[0].outstanding_balance || 0));
        }
    }

    function outstandingParams(extra = {}) {
        const source = currentSource();
        const method = currentMethod();
        const params = new URLSearchParams({
            source_type: source === 'patient' ? 'patient' : source,
            payment_method: method,
            ...extra,
        });

        if (patientSelect?.value) params.set('patient_id', patientSelect.value);
        if (companySelect?.value) params.set('company_id', companySelect.value);
        if (contractorSelect?.value) params.set('contractor_id', contractorSelect.value);
        if (method === 'month_wise' && coverageMonthSelect?.value) {
            params.set('coverage_month', coverageMonthSelect.value);
        }

        return params;
    }

    async function loadOutstanding() {
        const source = currentSource();
        const method = currentMethod();
        if ((source === 'company' || source === 'contractor') && isOrgAllocationMethod(method)) {
            if (source === 'company' && !companySelect?.value) {
                body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Select a company first.</td></tr>';
                return;
            }
            if (source === 'contractor' && !contractorSelect?.value) {
                body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Select a contractor first.</td></tr>';
                return;
            }
            if (method === 'month_wise' && !coverageMonthSelect?.value) {
                body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Select the month to clear first.</td></tr>';
                return;
            }
        }

        body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Loading…</td></tr>';
        try {
            const res = await fetch(outstandingUrl + '?' + outstandingParams().toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const json = await res.json();
            renderRows(json.data || [], json.total_outstanding);
        } catch (e) {
            body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Could not load patients.</td></tr>';
        }
    }

    async function searchPatients(term) {
        const source = currentSource();
        const method = currentMethod();
        // For company/contractor individual mode, filter by company/contractor.
        // For top-level individual patient source, search all outstanding patients.
        const params = outstandingParams({ q: term || '' });
        if (source === 'patient') {
            params.set('source_type', 'patient');
            params.delete('company_id');
            params.delete('contractor_id');
            params.delete('patient_id');
        } else if (method === 'individual') {
            // Keep company/contractor filters; do not lock to a single patient_id while searching
            params.delete('patient_id');
        }

        const res = await fetch(outstandingUrl + '?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('Patient search failed');
        const json = await res.json();
        return (json.data || []).map((p) => ({
            id: p.id,
            text: p.address ? `${p.name} — ${p.address}` : p.name,
            outstanding: p.outstanding_balance,
        }));
    }

    function initPatientSelect() {
        if (!hasJquery || !patientSelect) return;
        destroySelect2(patientSelect);
        patientSelect.disabled = false;
        jQuery(patientSelect).select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: 'Select patient',
            dropdownParent: jQuery(document.body),
            minimumInputLength: 0,
            ajax: {
                delay: 250,
                transport: function (params, success, failure) {
                    searchPatients(params.data?.q || '').then(success).catch(failure);
                },
                processResults: function (data) {
                    return { results: Array.isArray(data) ? data : [] };
                },
            },
        });
        jQuery(patientSelect).off('change.paymentPatient').on('change.paymentPatient', function () {
            if (!this.value) return;
            if (currentMethod() === 'individual') {
                // Prefill amount from selected option text/outstanding via a quick load
                loadOutstanding();
            }
        });
        refreshSelect2Widths();
    }

    function resetPaymentAmount() {
        if (amountInput) {
            amountInput.value = '';
        }
        recalcAllocated();
    }

    function resetAllocationPlaceholder() {
        body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Load outstanding patients to allocate.</td></tr>';
        resetPaymentAmount();
    }

    methodRadios().forEach((radio) => {
        radio.addEventListener('change', function () {
            if (!this.checked) return;
            setPaymentMethod(this.value);
            resetAllocationPlaceholder();
            if (patientSelect && hasJquery) {
                jQuery(patientSelect).val(null).trigger('change');
            }
            if (this.value === 'month_wise' && companySelect?.value) {
                loadCoverageMonths(false);
            } else if (this.value === 'bulk' && companySelect?.value) {
                refillCoverageMonthOptions([]);
                loadOutstanding();
            } else {
                refillCoverageMonthOptions([]);
            }
        });
    });

    if (hasJquery && companySelect) {
        jQuery(companySelect).on('change.paymentCompany', function () {
            const companyId = this.value || '';
            if (currentSource() === 'contractor') {
                loadContractorsForCompany(companyId, false).then(() => {
                    resetAllocationPlaceholder();
                    refillCoverageMonthOptions([]);
                    if (hasJquery && patientSelect) jQuery(patientSelect).val(null).trigger('change');
                });
            } else if (currentSource() === 'company') {
                resetAllocationPlaceholder();
                if (hasJquery && patientSelect) jQuery(patientSelect).val(null).trigger('change');
                if (currentMethod() === 'month_wise') {
                    loadCoverageMonths(false);
                } else if (currentMethod() === 'bulk' && companyId) {
                    refillCoverageMonthOptions([]);
                    loadOutstanding();
                } else {
                    refillCoverageMonthOptions([]);
                }
            }
        });
    }

    if (hasJquery && contractorSelect) {
        initBasicSelect2(contractorSelect, 'Select contractor');
        jQuery(contractorSelect).on('change.paymentContractor', function () {
            resetAllocationPlaceholder();
            if (hasJquery && patientSelect) jQuery(patientSelect).val(null).trigger('change');
            if (currentMethod() === 'month_wise') {
                loadCoverageMonths(false);
            } else if (currentMethod() === 'bulk' && this.value) {
                refillCoverageMonthOptions([]);
                loadOutstanding();
            } else {
                refillCoverageMonthOptions([]);
            }
        });
    }

    if (hasJquery && coverageMonthSelect) {
        initBasicSelect2(coverageMonthSelect, 'Select month');
        jQuery(coverageMonthSelect).on('change.paymentMonth', function () {
            resetAllocationPlaceholder();
            if (currentMethod() === 'month_wise' && this.value) {
                loadOutstanding();
            }
        });
    }

    if (hasJquery && sourceSelect) {
        jQuery(sourceSelect).on('change.paymentSource', function () {
            if (currentSource() === 'company' || currentSource() === 'contractor') {
                setPaymentMethod(selectedMethodValue());
            } else {
                syncUi();
            }
            resetAllocationPlaceholder();
            refillCoverageMonthOptions([]);
            if (hasJquery && patientSelect) jQuery(patientSelect).val(null).trigger('change');
            if (currentSource() === 'contractor' && companySelect?.value) {
                loadContractorsForCompany(companySelect.value, true);
            }
            if (currentSource() === 'company' && companySelect?.value) {
                if (currentMethod() === 'month_wise') {
                    loadCoverageMonths(false);
                } else if (currentMethod() === 'bulk') {
                    loadOutstanding();
                }
            }
        });
    }

    loadBtn?.addEventListener('click', loadOutstanding);

    amountInput?.addEventListener('input', onPaymentAmountChanged);
    amountInput?.addEventListener('change', onPaymentAmountChanged);

    // Boot
    setPaymentMethod(selectedMethodValue());
    if (companySelect?.value) {
        loadContractorsForCompany(companySelect.value, true).then(() => {
            if (currentMethod() === 'month_wise') {
                loadCoverageMonths(true);
            } else if (currentMethod() === 'bulk') {
                loadOutstanding();
            }
        });
    } else {
        refillContractorOptions([], false);
        refillCoverageMonthOptions([]);
    }

    if (currentMethod() === 'individual' && patientSelect?.value) {
        loadOutstanding();
    }
})();
</script>
@endpush
