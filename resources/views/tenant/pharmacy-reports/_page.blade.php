@php
    $slug = $slug ?? 'report';
    $suppliers = $suppliers ?? collect();
    $hasSupplier = $suppliers instanceof \Illuminate\Support\Collection ? $suppliers->isNotEmpty() : ! empty($suppliers);
    $hasDates = in_array($slug, [
        'purchases', 'supplier-purchases', 'supplier-payments', 'supplier-ledger',
        'purchase-returns', 'stock-movement',
    ], true);
    $routeName = 'tenant.pharmacy-reports.'.$slug;
@endphp

<div class="sehat-card sehat-list-panel">
    <div class="sehat-list-toolbar">
        <div class="sehat-list-heading">
            <h1 class="page-title">{{ $title }}</h1>
            <p class="sehat-page-subtitle mb-0">Filter, export CSV or download PDF</p>
        </div>
        <div class="sehat-list-controls">
            <form class="sehat-list-filters" method="GET" data-sehat-filter id="pharmacyReportFilter" @if($hasDates) data-sehat-daterange data-from="[name=from]" data-to="[name=to]" @endif>
                <input name="q" value="{{ request('q') }}" class="form-control sehat-search-input" placeholder="Search" autocomplete="off">
                @if($hasSupplier)
                    <select name="supplier_id" class="form-select js-select2" data-placeholder="All suppliers" data-allow-clear="true">
                        <option value="">All suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($slug === 'expiry')
                    <input type="number" name="days" class="form-control" value="{{ request('days', $days ?? 90) }}" min="1" max="730" placeholder="Days" style="max-width:100px">
                    <select name="include_expired" class="form-select js-select2" data-placeholder="Expired" data-allow-clear="false">
                        <option value="1" @selected(request('include_expired', '1') === '1')>Include expired</option>
                        <option value="0" @selected(request('include_expired') === '0')>Upcoming only</option>
                    </select>
                @endif
                @if($slug === 'batches')
                    <select name="available_only" class="form-select js-select2" data-placeholder="Availability" data-allow-clear="false">
                        <option value="1" @selected(request('available_only', '1') === '1')>Available only</option>
                        <option value="0" @selected(request('available_only') === '0')>All batches</option>
                    </select>
                @endif
                @if($slug === 'supplier-outstanding')
                    <select name="status" class="form-select js-select2" data-placeholder="Status" data-allow-clear="true">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                @endif
                @if($slug === 'supplier-ledger')
                    <select name="entry_type" class="form-select js-select2" data-placeholder="Entry type" data-allow-clear="true">
                        <option value="">All types</option>
                        <option value="opening" @selected(request('entry_type') === 'opening')>Opening</option>
                        <option value="purchase" @selected(request('entry_type') === 'purchase')>Purchase</option>
                        <option value="payment" @selected(request('entry_type') === 'payment')>Payment</option>
                        <option value="return" @selected(request('entry_type') === 'return')>Return</option>
                        <option value="adjustment" @selected(request('entry_type') === 'adjustment')>Adjustment</option>
                    </select>
                @endif
                @if($slug === 'stock-movement')
                    <select name="type" class="form-select js-select2" data-placeholder="Type" data-allow-clear="true">
                        <option value="">All types</option>
                        <option value="purchase" @selected(request('type') === 'purchase')>Purchase</option>
                        <option value="purchase_return" @selected(request('type') === 'purchase_return')>Purchase return</option>
                        <option value="prescription" @selected(request('type') === 'prescription')>Prescription</option>
                        <option value="adjustment" @selected(request('type') === 'adjustment')>Adjustment</option>
                    </select>
                @endif
                @if($hasDates)
                    <input type="text" name="from" value="{{ request('from') ? sehat_date(request('from')) : '' }}" class="form-control js-datepicker" placeholder="From" autocomplete="off">
                    <input type="text" name="to" value="{{ request('to') ? sehat_date(request('to')) : '' }}" class="form-control js-datepicker" placeholder="To" autocomplete="off">
                @endif
                <button type="submit" class="btn btn-sehat-outline">Apply</button>
                <button type="button" class="btn btn-sehat-ghost" data-sehat-filter-reset>Reset</button>
            </form>
            <a href="{{ route($routeName, array_merge(request()->except(['page', 'export']), ['export' => 'csv'])) }}" class="btn btn-sehat-outline">
                <i class="bi bi-filetype-csv"></i> CSV
            </a>
            <a href="{{ route($routeName, array_merge(request()->except(['page', 'export']), ['export' => 'pdf'])) }}" class="btn btn-sehat-outline">
                <i class="bi bi-filetype-pdf"></i> PDF
            </a>
            <a href="{{ route('tenant.pharmacy-reports.index') }}" class="btn btn-sehat-ghost">All reports</a>
        </div>
    </div>

    <div id="sehat-list"
         data-sehat-list
         data-url="{{ route($routeName) }}"
         data-sehat-filter="#pharmacyReportFilter"
         data-page="{{ $rows->currentPage() }}">
        @include('tenant.pharmacy-reports._table', ['headers' => $headers, 'rows' => $rows])
    </div>
</div>
