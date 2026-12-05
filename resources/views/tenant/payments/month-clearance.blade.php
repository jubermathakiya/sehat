@extends('layouts.tenant')
@section('title', 'Month-wise clearance')
@section('page_title', 'Month-wise clearance')
@section('content')
<div class="sehat-list-toolbar mb-3">
    <div class="sehat-list-heading">
        <h1 class="page-title">Month-wise clearance</h1>
        <p class="sehat-page-subtitle mb-0">See which months are cleared or still pending for a company / contractor</p>
    </div>
    <div class="sehat-list-controls">
        <a href="{{ route('tenant.payments.index') }}" class="btn btn-sehat-ghost">Back to payments</a>
        <a href="{{ route('tenant.payments.create') }}" class="btn btn-sehat-primary">Record payment</a>
    </div>
</div>

<div class="sehat-card mb-4">
    <form method="GET" class="row g-3 align-items-end" data-sehat-validate>
        <div class="col-md-3">
            <label class="form-label" for="source_type">Type</label>
            <select name="source_type" id="source_type" class="form-select js-select2" data-placeholder="Select type" data-allow-clear="false">
                <option value="company" @selected($source_type === 'company')>Company</option>
                <option value="contractor" @selected($source_type === 'contractor')>Company + contractor</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="company_id">Company</label>
            <select name="company_id" id="company_id" class="form-select js-select2" data-placeholder="Select company" data-allow-clear="true" data-contractors-url="{{ route('tenant.patients.contractors-by-company') }}">
                <option value="">Select company</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" @selected((string) $company_id === (string) $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3" id="contractorWrap" @if($source_type !== 'contractor') hidden @endif>
            <label class="form-label" for="contractor_id">Contractor</label>
            <select name="contractor_id" id="contractor_id" class="form-select js-select2" data-placeholder="Select contractor" data-allow-clear="true">
                <option value="">Select contractor</option>
                @foreach($contractors as $contractor)
                    <option value="{{ $contractor->id }}" @selected((string) $contractor_id === (string) $contractor->id)>
                        {{ $contractor->name }} ({{ $contractor->contractor_code }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sehat-primary">Show months</button>
        </div>
    </form>
</div>

@if(!$company_id || ($source_type === 'contractor' && !$contractor_id))
    <div class="sehat-card">
        <p class="text-muted mb-0">Select a company{{ $source_type === 'contractor' ? ' and contractor' : '' }} to view month-wise payment status.</p>
    </div>
@else
    <div class="sehat-card sehat-list-panel">
        <div class="table-responsive">
            <table class="table sehat-table sehat-table-ref mb-0">
                <thead>
                    <tr>
                        <th class="text-start">Month</th>
                        <th class="text-center">Patients</th>
                        <th class="text-center">Charges</th>
                        <th class="text-center">Received</th>
                        <th class="text-center">Due</th>
                        <th class="text-center">Status</th>
                        <th class="text-start">Payments</th>
                        <th class="text-start">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="text-start fw-semibold">{{ $row['month_label'] }}</td>
                        <td class="text-center">{{ $row['patients'] }}</td>
                        <td class="text-center">₹{{ number_format((float) $row['total_charges'], 0) }}</td>
                        <td class="text-center">₹{{ number_format((float) $row['total_paid'], 0) }}</td>
                        <td class="text-center {{ (float) $row['outstanding'] > 0 ? 'text-danger fw-semibold' : '' }}">
                            ₹{{ number_format((float) $row['outstanding'], 0) }}
                        </td>
                        <td class="text-center">
                            @include('partials.sehat-status-badge', ['status' => $row['status']])
                        </td>
                        <td class="text-start">
                            @forelse($row['payments'] as $payment)
                                <div>
                                    <a href="{{ route('tenant.payments.show', $payment) }}" class="sehat-link-strong">{{ $payment->payment_number }}</a>
                                    <span class="text-muted small">· {{ sehat_date($payment->payment_date) }} · ₹{{ number_format((float) $payment->amount, 0) }}</span>
                                </div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                        <td class="text-start">
                            @if((float) $row['outstanding'] > 0)
                                <a class="btn btn-sehat-outline btn-sm"
                                   href="{{ route('tenant.payments.create', [
                                       'source_type' => $source_type,
                                       'payment_method' => 'month_wise',
                                       'company_id' => $company_id,
                                       'contractor_id' => $contractor_id,
                                       'coverage_month' => $row['coverage_month'],
                                   ]) }}">
                                    Clear month
                                </a>
                            @else
                                <span class="text-muted small">Cleared</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="sehat-empty-row">
                        <td colspan="8" class="text-center text-muted">No patient months found for this selection.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const source = document.getElementById('source_type');
    const company = document.getElementById('company_id');
    const contractor = document.getElementById('contractor_id');
    const contractorWrap = document.getElementById('contractorWrap');
    const hasJquery = window.jQuery && jQuery.fn.select2;

    function syncContractor() {
        const show = source?.value === 'contractor';
        if (contractorWrap) contractorWrap.hidden = !show;
    }

    async function loadContractors(companyId, keep) {
        if (!contractor || !hasJquery) return;
        const $c = jQuery(contractor);
        const keepVal = keep ? String($c.val() || '') : '';
        $c.empty().append(new Option('Select contractor', '', false, false));
        if (!companyId) {
            $c.val('').trigger('change');
            return;
        }
        try {
            const url = company.getAttribute('data-contractors-url') + '?company_id=' + encodeURIComponent(companyId);
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const json = await res.json();
            (json.data || []).forEach((row) => {
                const selected = keepVal && String(row.id) === keepVal;
                $c.append(new Option(row.name + (row.contractor_code ? ' (' + row.contractor_code + ')' : ''), row.id, selected, selected));
            });
            $c.trigger('change');
        } catch (e) {
            $c.val('').trigger('change');
        }
    }

    if (hasJquery && source) {
        jQuery(source).on('change', syncContractor);
    }
    if (hasJquery && company) {
        jQuery(company).on('change', function () {
            if (source?.value === 'contractor') {
                loadContractors(this.value || '', false);
            }
        });
    }
    syncContractor();
})();
</script>
@endpush
