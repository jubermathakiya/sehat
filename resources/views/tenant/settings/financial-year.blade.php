@extends('layouts.tenant')
@section('title','Financial Year')
@section('page_title', 'Financial Year')
@section('content')
<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Financial Year</h1>
        <p class="sehat-page-subtitle mb-0">Lists, reports and new records use this year. You can open a previous year. Future years are not available.</p>
    </div>
</div>
<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.financial-year.update') }}"
          data-sehat-ajax
          data-sehat-validate
          data-loading-text="Saving…">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-8 col-lg-6">
                <label class="form-label" for="financial_year">Financial year <span class="text-danger">*</span></label>
                <select id="financial_year"
                        name="financial_year"
                        class="form-select js-select2 @error('financial_year') is-invalid @enderror"
                        data-placeholder="Financial year"
                        data-allow-clear="false"
                        data-sehat-required>
                    @foreach($options as $year => $label)
                        <option value="{{ $year }}" @selected((int) old('financial_year', $selected) === (int) $year)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('financial_year')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="form-text">A financial year runs from 1 April to 31 March. The clinic is currently using {{ \App\Support\FinancialYear::label($selected) }} ({{ $periodLabel }}).</div>
            </div>
        </div>
        <div class="sehat-form-actions">
            <a href="{{ route('tenant.dashboard') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Save Financial Year</button>
        </div>
    </form>
</div>
@endsection
