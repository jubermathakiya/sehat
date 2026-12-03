@extends('layouts.tenant')
@section('title', 'Record payment')
@section('page_title', 'Record payment')
@section('content')
@php
    $source = old('source_type', $prefill['source_type'] ?? 'patient');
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
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Payment date <span class="text-danger">*</span></label>
                <input type="text" name="payment_date" class="form-control js-datepicker" value="{{ old('payment_date', now()->toDateString()) }}" data-sehat-required autocomplete="off" placeholder="YYYY-MM-DD">
            </div>
            <div class="col-md-4">
                <label class="form-label">Source <span class="text-danger">*</span></label>
                <select name="source_type" id="paymentSourceType" class="form-select js-select2" data-sehat-required data-placeholder="Select source" data-allow-clear="false">
                    @foreach(\App\Models\Tenant\Payment::SOURCE_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected($source === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Payment mode <span class="text-danger">*</span></label>
                <select name="payment_mode" class="form-select js-select2" data-sehat-required data-placeholder="Select mode" data-allow-clear="false">
                    @foreach(\App\Models\Tenant\Payment::PAYMENT_MODES as $value => $label)
                        <option value="{{ $value }}" @selected(old('payment_mode', 'cash') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 payment-source-field" data-sources="patient">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <select name="patient_id" id="paymentPatientId" class="form-select js-select2" data-placeholder="Select patient" data-allow-clear="true">
                    <option value="">Select patient</option>
                    @if($prefillPatient)
                        <option value="{{ $prefillPatient->id }}" selected>
                            {{ $prefillPatient->name }} — due ₹{{ number_format((float) $prefillPatient->outstanding_balance, 2) }}
                        </option>
                    @endif
                </select>
                <div class="form-text">Search patients with outstanding balance after choosing source.</div>
            </div>

            <div class="col-md-6 payment-source-field" data-sources="company contractor">
                <label class="form-label">Company <span class="text-danger source-required-company">*</span></label>
                <select name="company_id" id="paymentCompanyId" class="form-select js-select2" data-placeholder="Select company" data-allow-clear="true">
                    <option value="">Select company</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) old('company_id', $prefill['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 payment-source-field" data-sources="contractor">
                <label class="form-label">Contractor <span class="text-danger">*</span></label>
                <select name="contractor_id" id="paymentContractorId" class="form-select js-select2" data-placeholder="Select contractor" data-allow-clear="true">
                    <option value="">Select contractor</option>
                    @foreach($contractors as $contractor)
                        <option value="{{ $contractor->id }}" @selected((string) old('contractor_id', $prefill['contractor_id'] ?? '') === (string) $contractor->id)>
                            {{ $contractor->name }} ({{ $contractor->contractor_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 payment-source-field" data-sources="other">
                <label class="form-label">Payer name <span class="text-danger">*</span></label>
                <input type="text" name="payer_name" class="form-control" value="{{ old('payer_name') }}" maxlength="150" placeholder="Who paid?">
            </div>

            <div class="col-md-4">
                <label class="form-label">Amount <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0.01" name="amount" id="paymentAmount" class="form-control" value="{{ old('amount', $prefillPatient?->outstanding_balance) }}" data-sehat-required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Reference</label>
                <input name="reference_number" class="form-control" value="{{ old('reference_number') }}" maxlength="255">
            </div>
            <div class="col-md-4">
                <label class="form-label">Notes</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}" maxlength="1000">
            </div>
        </div>

        <div class="mt-4 payment-source-field" data-sources="patient company contractor" id="allocationPanel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Allocate to patients</h2>
                <button type="button" class="btn btn-sehat-ghost btn-sm" id="loadOutstandingBtn">Load outstanding</button>
            </div>
            <p class="small text-muted mb-2">For company / contractor payments, allocate the receipt across patients. Individual patient payments auto-allocate.</p>
            <div class="table-responsive">
                <table class="table sehat-table mb-0" id="allocationTable">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th class="text-end">Outstanding</th>
                            <th class="text-end" style="width:160px">Allocate</th>
                        </tr>
                    </thead>
                    <tbody id="allocationBody">
                        <tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Load outstanding patients to allocate.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-2 small">Allocated total: <strong id="allocatedTotal">₹0.00</strong></div>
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
    const allocatedTotalEl = document.getElementById('allocatedTotal');
    const loadBtn = document.getElementById('loadOutstandingBtn');
    const patientSelect = document.getElementById('paymentPatientId');
    const outstandingUrl = @json(route('tenant.payments.outstanding-patients'));
    const patientsSearchUrl = @json(route('tenant.patients.search'));

    function currentSource() {
        return sourceSelect?.value || 'patient';
    }

    function toggleSourceFields() {
        const source = currentSource();
        document.querySelectorAll('.payment-source-field').forEach((el) => {
            const sources = (el.getAttribute('data-sources') || '').split(/\s+/);
            el.classList.toggle('d-none', !sources.includes(source));
        });
        if (source === 'patient' && patientSelect?.value) {
            // keep single-patient allocation synced
        }
    }

    function formatMoney(n) {
        return '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcAllocated() {
        let total = 0;
        body.querySelectorAll('input[name$="[amount]"]').forEach((input) => {
            total += parseFloat(input.value || '0') || 0;
        });
        allocatedTotalEl.textContent = formatMoney(total);
    }

    function renderRows(rows) {
        if (!rows.length) {
            body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">No outstanding patients found.</td></tr>';
            recalcAllocated();
            return;
        }

        body.innerHTML = rows.map((row, index) => {
            const due = Number(row.outstanding_balance || 0);
            const prefill = currentSource() === 'patient' ? due : 0;
            return `
                <tr>
                    <td>
                        <input type="hidden" name="allocations[${index}][patient_id]" value="${row.id}">
                        <strong>${row.name}</strong>
                        <div class="small text-muted">${row.patient_code || ''}${row.mobile ? ' · ' + row.mobile : ''}</div>
                    </td>
                    <td class="text-end">${formatMoney(due)}</td>
                    <td class="text-end">
                        <input type="number" step="0.01" min="0" max="${due}" name="allocations[${index}][amount]" class="form-control form-control-sm text-end allocation-amount" value="${prefill || ''}">
                    </td>
                </tr>
            `;
        }).join('');

        body.querySelectorAll('.allocation-amount').forEach((input) => {
            input.addEventListener('input', recalcAllocated);
        });
        recalcAllocated();

        if (currentSource() === 'patient' && rows[0] && (!amountInput.value || Number(amountInput.value) === 0)) {
            amountInput.value = Number(rows[0].outstanding_balance || 0).toFixed(2);
        }
    }

    async function loadOutstanding() {
        const source = currentSource();
        const params = new URLSearchParams({ source_type: source });
        if (source === 'patient' && patientSelect?.value) params.set('patient_id', patientSelect.value);
        if (source === 'company') params.set('company_id', document.getElementById('paymentCompanyId')?.value || '');
        if (source === 'contractor') params.set('contractor_id', document.getElementById('paymentContractorId')?.value || '');

        body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Loading…</td></tr>';
        try {
            const res = await fetch(outstandingUrl + '?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const json = await res.json();
            renderRows(json.data || []);
        } catch (e) {
            body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Could not load patients.</td></tr>';
        }
    }

    // Lightweight patient search for individual payments: outstanding patients via same endpoint with q.
    async function searchPatients(term) {
        const params = new URLSearchParams({ source_type: 'patient', q: term || '' });
        const res = await fetch(outstandingUrl + '?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
        const json = await res.json();
        return (json.data || []).map((p) => ({
            id: p.id,
            text: `${p.name} — due ₹${Number(p.outstanding_balance || 0).toFixed(2)}`,
            outstanding: p.outstanding_balance,
        }));
    }

    if (window.jQuery && jQuery.fn.select2 && patientSelect) {
        const $patient = jQuery(patientSelect);
        $patient.select2({
            width: '100%',
            allowClear: true,
            placeholder: 'Select patient',
            ajax: {
                delay: 250,
                transport: function (params, success, failure) {
                    searchPatients(params.data.q).then(success).catch(failure);
                },
                processResults: function (data) {
                    return { results: data };
                }
            }
        });
        $patient.on('change', function () {
            if (currentSource() === 'patient') loadOutstanding();
        });
    }

    sourceSelect?.addEventListener('change', () => {
        toggleSourceFields();
        body.innerHTML = '<tr class="sehat-empty-row"><td colspan="3" class="text-center text-muted">Load outstanding patients to allocate.</td></tr>';
        recalcAllocated();
    });
    loadBtn?.addEventListener('click', loadOutstanding);
    document.getElementById('paymentCompanyId')?.addEventListener('change', () => {
        if (currentSource() === 'company') loadOutstanding();
    });
    document.getElementById('paymentContractorId')?.addEventListener('change', () => {
        if (currentSource() === 'contractor') loadOutstanding();
    });

    toggleSourceFields();
    if (currentSource() === 'patient' && patientSelect?.value) {
        loadOutstanding();
    }
})();
</script>
@endpush
