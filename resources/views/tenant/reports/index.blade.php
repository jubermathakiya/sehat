@extends('layouts.tenant')
@section('title','Monthly Reports')
@section('page_title', 'Reports')
@section('content')
@php
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
    $activeFilterCount = collect(['company_id', 'contractor_id', 'payment'])
        ->filter(fn ($key) => filled(request($key)))
        ->count();
    if ((int) $month !== (int) now()->month) {
        $activeFilterCount++;
    }
@endphp

<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Monthly Reports - <span data-report-month-label>{{ $month_label ?? '' }}</span></h1>
            <p class="sehat-page-subtitle mb-0">Patient, family and payment summary for FY {{ $financial_year_label }}</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="reportsFilter" role="search">
                <input name="q"
                       value="{{ request('q', $q ?? '') }}"
                       class="form-control sehat-search-input"
                       placeholder="Search name/mobile"
                       autocomplete="off">

                <div class="sehat-filter-dropdown">
                    <button type="button"
                            class="btn btn-sehat-filter"
                            data-sehat-filter-toggle
                            aria-expanded="false"
                            aria-controls="reportsFilterPanel"
                            title="Filter">
                        <i class="bi bi-sliders"></i>
                        <span class="sehat-filter-badge" data-sehat-filter-badge @if($activeFilterCount < 1) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
                    </button>

                    <div class="sehat-filter-panel"
                         id="reportsFilterPanel"
                         data-sehat-filter-panel
                         aria-hidden="true">
                        <div class="sehat-filter-panel-header">
                            <h6 class="sehat-filter-panel-title">Filter by</h6>
                            <button type="button" class="btn-sehat-filter-close" data-sehat-filter-close aria-label="Close">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div class="sehat-filter-panel-body">
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_month">Month</label>
                                <select id="filter_month"
                                        name="month"
                                        class="form-select js-select2"
                                        data-placeholder="Month"
                                        data-allow-clear="false"
                                        data-sehat-filter-ignore>
                                    @foreach($months as $num => $label)
                                        <option value="{{ $num }}" @selected((int) $month === (int) $num)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_company_id">Company</label>
                                <select id="filter_company_id"
                                        name="company_id"
                                        class="form-select js-select2"
                                        data-placeholder="All companies"
                                        data-allow-clear="true"
                                        data-report-company
                                        data-contractors-url="{{ route('tenant.patients.contractors-by-company') }}">
                                    <option value="">All companies</option>
                                    @foreach($companies as $companyOption)
                                        <option value="{{ $companyOption->id }}" @selected((string) $company_id === (string) $companyOption->id)>{{ $companyOption->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_contractor_id">Contractor</label>
                                <select id="filter_contractor_id"
                                        name="contractor_id"
                                        class="form-select js-select2"
                                        data-placeholder="All contractors"
                                        data-allow-clear="true"
                                        data-report-contractor>
                                    <option value="">All contractors</option>
                                    @foreach($contractors as $contractorOption)
                                        <option value="{{ $contractorOption->id }}" @selected((string) $contractor_id === (string) $contractorOption->id)>{{ $contractorOption->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sehat-filter-field">
                                <label class="form-label" for="filter_payment">Payment</label>
                                <select id="filter_payment"
                                        name="payment"
                                        class="form-select js-select2"
                                        data-placeholder="All payments"
                                        data-allow-clear="true">
                                    <option value="">All payments</option>
                                    <option value="received" @selected(($payment ?? request('payment')) === 'received')>Received</option>
                                    <option value="due" @selected(($payment ?? request('payment')) === 'due')>Due</option>
                                </select>
                            </div>
                        </div>
                        <div class="sehat-filter-panel-footer">
                            <button type="button" class="btn btn-sehat-outline" data-sehat-filter-reset>Clear All</button>
                            <button type="submit" class="btn btn-sehat-primary">Apply Filter</button>
                        </div>
                    </div>
                </div>
            </form>
            <a href="{{ route('tenant.reports.pdf', request()->query()) }}"
               class="btn btn-sehat-primary"
               id="reportsPdfBtn"
               data-pdf-base="{{ route('tenant.reports.pdf') }}">
                <i class="bi bi-file-earmark-pdf"></i> Download PDF
            </a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route('tenant.reports.index') }}"
         data-sehat-filter="#reportsFilter">
        @include('tenant.reports._results')
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  function bindReportFilters(root) {
    var $root = window.jQuery ? window.jQuery(root || document) : null;
    if (!$root) return;
    var $company = $root.find('[data-report-company]');
    var $contractor = $root.find('[data-report-contractor]');
    if (!$company.length || $company.data('report-bound')) return;
    $company.data('report-bound', true);

    function setContractorOptions(rows, keepSelected) {
      var current = keepSelected ? $contractor.val() : '';
      var html = '<option value="">All contractors</option>';
      (rows || []).forEach(function (row) {
        html += '<option value="' + row.id + '">' + row.name + '</option>';
      });
      $contractor.html(html);
      if (current && (rows || []).some(function (r) { return String(r.id) === String(current); })) {
        $contractor.val(current);
      } else {
        $contractor.val('');
      }
      $contractor.trigger('change');
    }

    $company.on('change.reportFilters', function () {
      var companyId = $company.val();
      var url = $company.data('contractors-url');
      if (!companyId || !url) {
        setContractorOptions([], false);
        return;
      }

      $contractor.prop('disabled', true);
      window.jQuery.getJSON(url, { company_id: companyId }).done(function (res) {
        setContractorOptions((res && res.data) || [], true);
      }).fail(function () {
        setContractorOptions([], false);
      }).always(function () {
        $contractor.prop('disabled', false);
      });
    });
  }

  function syncPdfLink() {
    var form = document.getElementById('reportsFilter');
    var btn = document.getElementById('reportsPdfBtn');
    if (!form || !btn) return;
    var base = btn.getAttribute('data-pdf-base');
    var params = new URLSearchParams(new FormData(form));
    ['q', 'month', 'company_id', 'contractor_id', 'payment'].forEach(function (key) {
      if (!params.get(key)) params.delete(key);
    });
    btn.href = base + (params.toString() ? ('?' + params.toString()) : '');
  }

  document.addEventListener('DOMContentLoaded', function () {
    bindReportFilters(document);
    syncPdfLink();
    var form = document.getElementById('reportsFilter');
    if (form) {
      form.addEventListener('change', syncPdfLink);
      form.addEventListener('input', syncPdfLink);
      form.addEventListener('submit', syncPdfLink);
      form.addEventListener('click', function (e) {
        if (!e.target.closest('[data-sehat-filter-reset]')) return;
        setTimeout(function () {
          var $month = window.jQuery ? window.jQuery('#filter_month') : null;
          if ($month && $month.length) {
            $month.val(String(new Date().getMonth() + 1)).trigger('change');
          }
          var search = form.querySelector('[name="q"]');
          if (search) search.value = '';
          syncPdfLink();
        }, 0);
      });
    }
  });
})();
</script>
@endpush
