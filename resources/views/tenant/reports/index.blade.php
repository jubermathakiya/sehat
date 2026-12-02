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
@endphp

<div class="sehat-card sehat-list-panel mb-3">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">Monthly Reports</h1>
            <p class="sehat-page-subtitle mb-0">Patient, family and payment summary for FY {{ $financial_year_label }}</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="reportsFilter">
                <span class="sehat-fy-chip sehat-fy-chip--static" title="Set in Financial Year settings">FY {{ $financial_year_label }}</span>
                <select name="month" class="form-select js-select2" data-placeholder="Month" data-allow-clear="false">
                    @foreach($months as $num => $label)
                        <option value="{{ $num }}" @selected((int) $month === (int) $num)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="company_id"
                        class="form-select js-select2"
                        data-placeholder="All companies"
                        data-allow-clear="true"
                        data-report-company
                        data-contractors-url="{{ route('tenant.patients.contractors-by-company') }}">
                    <option value="">All companies</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) $company_id === (string) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
                <select name="contractor_id"
                        class="form-select js-select2"
                        data-placeholder="All contractors"
                        data-allow-clear="true"
                        data-report-contractor>
                    <option value="">All contractors</option>
                    @foreach($contractors as $contractor)
                        <option value="{{ $contractor->id }}" @selected((string) $contractor_id === (string) $contractor->id)>{{ $contractor->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sehat-outline">Apply</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route('tenant.reports.pdf', request()->query()) }}"
               class="btn btn-sehat-primary"
               id="reportsPdfBtn"
               data-pdf-base="{{ route('tenant.reports.pdf') }}">
                <i class="bi bi-file-earmark-pdf"></i> Download PDF
            </a>
        </div>
    </div>
</div>

<div id="sehat-list"
     data-sehat-list
     data-url="{{ route('tenant.reports.index') }}"
     data-sehat-filter="#reportsFilter">
    @include('tenant.reports._results')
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
    ['month', 'company_id', 'contractor_id'].forEach(function (key) {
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
      form.addEventListener('submit', syncPdfLink);
    }
  });
})();
</script>
@endpush
