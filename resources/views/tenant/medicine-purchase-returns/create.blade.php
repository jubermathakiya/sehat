@extends('layouts.tenant')
@section('title','New Purchase Return')
@section('page_title', 'New Purchase Return')
@section('content')
@php
    $batchesJson = $batches->map(fn ($b) => [
        'id' => $b->id,
        'medicine_id' => $b->medicine_id,
        'medicine_name' => $b->medicine?->name,
        'batch_number' => $b->batch_number,
        'expiry_date' => $b->expiry_date ? sehat_date($b->expiry_date) : null,
        'quantity_available' => $b->quantity_available,
        'purchase_rate' => $b->purchase_rate,
        'supplier_id' => $b->supplier_id,
    ])->values();
    $purchasesJson = $purchases->map(fn ($p) => [
        'id' => $p->id,
        'supplier_id' => $p->supplier_id,
        'label' => ($p->invoice_number ?: '#'.$p->id).' · '.optional($p->invoice_date)->format('d-m-Y').' · ₹'.number_format((float) $p->grand_total, 2),
    ])->values();
@endphp

<div class="sehat-page-header">
    <div>
        <h1 class="page-title">New Purchase Return</h1>
        <p class="sehat-page-subtitle mb-0">Select supplier, batches and quantities to return</p>
    </div>
    <a href="{{ route('tenant.medicine-purchase-returns.index') }}" class="btn btn-sehat-ghost">Back</a>
</div>

<div class="sehat-card">
    <form method="POST"
          action="{{ route('tenant.medicine-purchase-returns.store') }}"
          id="purchaseReturnForm"
          data-sehat-ajax
          data-sehat-validate
          data-sehat-redirect="{{ route('tenant.medicine-purchase-returns.index') }}"
          data-loading-text="Saving…">
        @csrf
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Supplier <span class="text-danger">*</span></label>
                <select name="supplier_id" id="returnSupplier" class="form-select js-select2 @error('supplier_id') is-invalid @enderror" data-sehat-required data-placeholder="Select supplier" data-allow-clear="false">
                    <option value="">Select supplier</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', request('supplier_id')) === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Related invoice</label>
                <select name="medicine_purchase_id" id="returnPurchase" class="form-select js-select2" data-placeholder="Optional" data-allow-clear="true">
                    <option value="">Optional</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Return date <span class="text-danger">*</span></label>
                <input type="text" name="return_date" class="form-control js-datepicker @error('return_date') is-invalid @enderror" value="{{ sehat_date_input(old('return_date', now())) }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
                @error('return_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Return number</label>
                <input name="return_number" class="form-control" value="{{ old('return_number') }}" placeholder="Auto if blank" maxlength="255">
            </div>
            <div class="col-md-8">
                <label class="form-label">Notes</label>
                <input name="notes" class="form-control" value="{{ old('notes') }}">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Items <span class="text-danger">*</span></h5>
            <button type="button" class="btn btn-sehat-outline btn-sm" id="addReturnItem"><i class="bi bi-plus-lg"></i> Add row</button>
        </div>
        @error('items')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
        <div class="table-responsive mb-3">
            <table class="table sehat-table align-middle">
                <thead>
                    <tr>
                        <th style="min-width:220px">Batch / medicine</th>
                        <th style="min-width:100px">Available</th>
                        <th style="min-width:100px">Qty</th>
                        <th style="min-width:110px">Rate</th>
                        <th style="min-width:110px">Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="returnItemsBody"></tbody>
            </table>
        </div>

        <div class="sehat-form-actions">
            <a href="{{ route('tenant.medicine-purchase-returns.index') }}" class="btn btn-sehat-ghost">Cancel</a>
            <button type="submit" class="btn btn-sehat-primary">Confirm Return</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const batches = @json($batchesJson);
  const purchases = @json($purchasesJson);
  const body = document.getElementById('returnItemsBody');
  const supplierEl = document.getElementById('returnSupplier');
  const purchaseEl = document.getElementById('returnPurchase');
  let idx = 0;

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
  }

  function filteredBatches() {
    const sid = supplierEl?.value;
    if (!sid) return batches;
    return batches.filter(b => String(b.supplier_id) === String(sid));
  }

  function refreshPurchases() {
    const sid = supplierEl?.value;
    const opts = purchases
      .filter(p => !sid || String(p.supplier_id) === String(sid))
      .map(p => `<option value="${p.id}">${escapeHtml(p.label)}</option>`)
      .join('');
    const current = purchaseEl.value;
    purchaseEl.innerHTML = `<option value="">Optional</option>${opts}`;
    if (window.jQuery) {
      jQuery(purchaseEl).val(current || null).trigger('change');
    }
  }

  function batchOptions(selectedId) {
    return filteredBatches().map(b => {
      const sel = String(selectedId || '') === String(b.id) ? ' selected' : '';
      const label = `${b.medicine_name || 'Medicine'} · ${b.batch_number || '—'} · avail ${b.quantity_available}`;
      return `<option value="${b.id}" data-medicine-id="${b.medicine_id}" data-rate="${b.purchase_rate}" data-avail="${b.quantity_available}"${sel}>${escapeHtml(label)}</option>`;
    }).join('');
  }

  function calcRow(tr) {
    const qty = Math.round(Number(tr.querySelector('[data-field=quantity]')?.value || 0) || 0);
    const rate = Math.round(Number(tr.querySelector('[data-field=rate]')?.value || 0) || 0);
    const amount = qty * rate;
    const out = tr.querySelector('[data-field=amount]');
    if (out) out.textContent = '₹' + amount.toLocaleString('en-IN', { maximumFractionDigits: 0 });
  }

  function addRow() {
    const i = idx++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>
        <select name="items[${i}][medicine_batch_id]" class="form-select js-select2 batch-select" data-placeholder="Select batch" data-allow-clear="false">
          <option value="">Select batch</option>
          ${batchOptions()}
        </select>
        <input type="hidden" name="items[${i}][medicine_id]" class="medicine-id" value="">
      </td>
      <td class="avail-cell text-muted">—</td>
      <td><input type="number" min="1" name="items[${i}][quantity]" class="form-control" data-field="quantity" value="1" data-sehat-required></td>
      <td><input type="number" step="1" min="0" name="items[${i}][rate]" class="form-control js-amount" data-sehat-amount data-field="rate" value="0" data-sehat-required placeholder="0"></td>
      <td data-field="amount">₹0</td>
      <td><button type="button" class="btn btn-sehat-icon btn-sehat-icon-danger remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>
    `;
    body.appendChild(tr);

    const batchSelect = tr.querySelector('.batch-select');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery(batchSelect).select2({ width: '100%', theme: 'bootstrap-5' });
      jQuery(batchSelect).on('change', function () {
        const opt = this.options[this.selectedIndex];
        tr.querySelector('.medicine-id').value = opt?.dataset?.medicineId || '';
        tr.querySelector('.avail-cell').textContent = opt?.dataset?.avail || '—';
        const rate = opt?.dataset?.rate;
        if (rate != null && rate !== '') {
          tr.querySelector('[data-field=rate]').value = String(Math.round(Number(rate) || 0));
        }
        calcRow(tr);
      });
    }

    if (window.SehatUI && typeof SehatUI.bindAmountFields === 'function') {
      SehatUI.bindAmountFields(tr);
    }

    tr.querySelectorAll('[data-field=quantity], [data-field=rate]').forEach(el => el.addEventListener('input', () => calcRow(tr)));
    tr.querySelector('.remove-row')?.addEventListener('click', () => {
      if (window.jQuery) jQuery(batchSelect).select2('destroy');
      tr.remove();
    });
  }

  function rebuildRows() {
    body.innerHTML = '';
    idx = 0;
    addRow();
  }

  supplierEl?.addEventListener('change', () => {
    refreshPurchases();
    rebuildRows();
  });

  document.getElementById('addReturnItem')?.addEventListener('click', addRow);

  refreshPurchases();
  addRow();
})();
</script>
@endpush
