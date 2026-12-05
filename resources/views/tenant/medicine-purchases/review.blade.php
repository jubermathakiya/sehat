@extends('layouts.tenant')
@section('title','Review Purchase Bill')
@section('page_title', 'Review Purchase Bill')
@section('content')
@php
    $meta = $purchase->extraction_meta ?? [];
    $extracted = $purchase->extracted_data ?? [];
    $supplierData = old('supplier', $extracted['supplier'] ?? [
        'name' => $purchase->supplier?->name,
        'contact_person' => $purchase->supplier?->contact_person,
        'mobile' => $purchase->supplier?->mobile,
        'email' => $purchase->supplier?->email,
        'address' => $purchase->supplier?->address,
        'gst_number' => $purchase->supplier?->gst_number,
        'drug_license_number' => $purchase->supplier?->drug_license_number,
    ]);
    $invoiceData = old('invoice', $extracted['invoice'] ?? [
        'invoice_number' => $purchase->invoice_number,
        'invoice_date' => $purchase->invoice_date ? sehat_date($purchase->invoice_date) : '',
        'invoice_type' => $purchase->invoice_type,
        'customer_name' => $purchase->customer_name,
        'subtotal' => $purchase->subtotal,
        'total_discount' => $purchase->total_discount,
        'gst_amount' => $purchase->gst_amount,
        'cgst' => $purchase->cgst,
        'sgst' => $purchase->sgst,
        'round_off' => $purchase->round_off,
        'grand_total' => $purchase->grand_total,
        'payment_terms' => $purchase->payment_terms,
    ]);
    $items = old('items', $purchase->items->map(fn ($item) => [
        'medicine_id' => $item->medicine_id,
        'serial_number' => $item->serial_number,
        'medicine_name' => $item->medicine_name,
        'hsn_code' => $item->hsn_code,
        'pack_size' => $item->pack_size,
        'manufacturer' => $item->manufacturer,
        'mrp' => $item->mrp,
        'batch_number' => $item->batch_number,
        'expiry_date' => $item->expiry_date ? sehat_date($item->expiry_date) : '',
        'quantity' => $item->quantity,
        'free_quantity' => $item->free_quantity,
        'purchase_rate' => $item->purchase_rate,
        'discount_percent' => $item->discount_percent,
        'gst_percent' => $item->gst_percent,
        'line_amount' => $item->line_amount,
        'create_medicine' => $item->create_medicine,
        'match_confidence' => $item->match_confidence,
    ])->values()->all());
    if (! empty($invoiceData['invoice_date'])) {
        $invoiceData['invoice_date'] = sehat_date_input($invoiceData['invoice_date']);
    }
    $items = collect($items)->map(function ($item) {
        if (! empty($item['expiry_date'])) {
            $item['expiry_date'] = sehat_date_input($item['expiry_date']);
        }

        return $item;
    })->values()->all();
    if (empty($items)) {
        $items = [[
            'medicine_id' => null,
            'serial_number' => 1,
            'medicine_name' => '',
            'hsn_code' => '',
            'pack_size' => '',
            'manufacturer' => '',
            'mrp' => '',
            'batch_number' => '',
            'expiry_date' => '',
            'quantity' => 0,
            'free_quantity' => 0,
            'purchase_rate' => '',
            'discount_percent' => 0,
            'gst_percent' => '',
            'line_amount' => '',
            'create_medicine' => true,
            'match_confidence' => null,
        ]];
    }
    $docUrl = $purchase->document_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($purchase->document_path) : null;
    $isImage = $purchase->document_mime && str_starts_with($purchase->document_mime, 'image/');
    $isPdf = $purchase->document_mime === 'application/pdf'
        || ($purchase->document_original_name && str_ends_with(strtolower($purchase->document_original_name), '.pdf'));
@endphp

<div class="sehat-page-header">
    <div>
        <h1 class="page-title">Review Purchase Bill</h1>
        <p class="sehat-page-subtitle mb-0">Correct extracted details, then save draft or confirm purchase</p>
    </div>
    <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-ghost">Back</a>
</div>

@if(!empty($meta['message']))
    <div class="alert sehat-alert sehat-alert-warning">
        <i class="bi bi-info-circle me-1"></i>{{ $meta['message'] }}
    </div>
@endif

@if($purchase->totals_mismatch)
    <div class="alert sehat-alert sehat-alert-danger">
        <i class="bi bi-exclamation-triangle me-1"></i>
        Invoice totals do not match line items. Please verify subtotal, GST, discount and grand total before confirming.
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="sehat-card h-100">
            <h5 class="mb-3">Bill document</h5>
            @if($docUrl)
                @if($isImage)
                    <a href="{{ $docUrl }}" target="_blank" rel="noopener">
                        <img src="{{ $docUrl }}" alt="Bill preview" class="img-fluid rounded border" style="max-height:420px;width:100%;object-fit:contain;">
                    </a>
                @elseif($isPdf)
                    <div class="border rounded p-4 text-center bg-light">
                        <i class="bi bi-file-earmark-pdf display-5 text-danger"></i>
                        <p class="mb-2 mt-2 small text-muted text-break">{{ $purchase->document_original_name }}</p>
                        <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="btn btn-sehat-outline btn-sm">
                            <i class="bi bi-box-arrow-up-right"></i> Open PDF
                        </a>
                    </div>
                @else
                    <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="btn btn-sehat-outline btn-sm">
                        <i class="bi bi-download"></i> Open document
                    </a>
                @endif
            @else
                <p class="text-muted mb-0">No document attached.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <form method="POST"
              action="{{ route('tenant.medicine-purchases.update-draft', $purchase) }}"
              id="purchaseReviewForm"
              data-loading-text="Saving…">
            @csrf
            @method('PUT')

            <div class="sehat-card mb-3">
                <h5 class="mb-3">Supplier</h5>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Existing supplier</label>
                        <select name="supplier_id" id="supplierSelect" class="form-select js-select2" data-placeholder="Select supplier" data-allow-clear="true">
                            <option value="">— Select or create below —</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    @selected((string) old('supplier_id', $purchase->supplier_id) === (string) $supplier->id)
                                    data-gst="{{ $supplier->gst_number }}"
                                    data-mobile="{{ $supplier->mobile }}">
                                    {{ $supplier->name }}
                                    @if($supplier->gst_number) ({{ $supplier->gst_number }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" name="create_supplier" id="createSupplier"
                                   @checked(old('create_supplier', ! $purchase->supplier_id))>
                            <label class="form-check-label" for="createSupplier">Create new supplier</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Supplier name</label>
                        <input name="supplier[name]" class="form-control" value="{{ $supplierData['name'] ?? '' }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Contact person</label>
                        <input name="supplier[contact_person]" class="form-control" value="{{ $supplierData['contact_person'] ?? '' }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Mobile</label>
                        <input name="supplier[mobile]" class="form-control" value="{{ $supplierData['mobile'] ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="supplier[email]" class="form-control" value="{{ $supplierData['email'] ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GST number</label>
                        <input name="supplier[gst_number]" class="form-control" value="{{ $supplierData['gst_number'] ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Drug license</label>
                        <input name="supplier[drug_license_number]" class="form-control" value="{{ $supplierData['drug_license_number'] ?? '' }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <input name="supplier[address]" class="form-control" value="{{ $supplierData['address'] ?? '' }}">
                    </div>
                </div>
            </div>

            <div class="sehat-card mb-3">
                <h5 class="mb-3">Invoice</h5>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Invoice number</label>
                        <input name="invoice[invoice_number]" class="form-control" value="{{ $invoiceData['invoice_number'] ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Invoice date</label>
                        <input type="text" name="invoice[invoice_date]" class="form-control js-datepicker" value="{{ !empty($invoiceData['invoice_date']) ? sehat_date_input($invoiceData['invoice_date']) : '' }}" autocomplete="off" placeholder="DD-MM-YYYY">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Invoice type</label>
                        <input name="invoice[invoice_type]" class="form-control" value="{{ $invoiceData['invoice_type'] ?? 'tax_invoice' }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Customer / billed to</label>
                        <input name="invoice[customer_name]" class="form-control" value="{{ $invoiceData['customer_name'] ?? '' }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Payment terms</label>
                        <input name="invoice[payment_terms]" class="form-control" value="{{ $invoiceData['payment_terms'] ?? '' }}">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Subtotal</label>
                        <input type="number" step="1" min="0" name="invoice[subtotal]" id="invoiceSubtotal" class="form-control js-amount" data-sehat-amount value="{{ isset($invoiceData['subtotal']) ? (int) round((float) $invoiceData['subtotal']) : '' }}" placeholder="0">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Discount</label>
                        <input type="number" step="1" min="0" name="invoice[total_discount]" id="invoiceDiscount" class="form-control js-amount" data-sehat-amount value="{{ (int) round((float) ($invoiceData['total_discount'] ?? 0)) }}" placeholder="0">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">GST</label>
                        <input type="number" step="1" min="0" name="invoice[gst_amount]" id="invoiceGst" class="form-control js-amount" data-sehat-amount value="{{ (int) round((float) ($invoiceData['gst_amount'] ?? 0)) }}" placeholder="0">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">CGST</label>
                        <input type="number" step="1" min="0" name="invoice[cgst]" class="form-control js-amount" data-sehat-amount value="{{ (int) round((float) ($invoiceData['cgst'] ?? 0)) }}" placeholder="0">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">SGST</label>
                        <input type="number" step="1" min="0" name="invoice[sgst]" class="form-control js-amount" data-sehat-amount value="{{ (int) round((float) ($invoiceData['sgst'] ?? 0)) }}" placeholder="0">
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label">Round off</label>
                        <input type="number" step="1" name="invoice[round_off]" id="invoiceRoundOff" class="form-control js-amount" data-sehat-amount data-sehat-amount-signed value="{{ (int) round((float) ($invoiceData['round_off'] ?? 0)) }}" placeholder="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Grand total</label>
                        <input type="number" step="1" min="0" name="invoice[grand_total]" id="invoiceGrandTotal" class="form-control js-amount fw-semibold {{ $purchase->totals_mismatch ? 'border-danger' : '' }}" data-sehat-amount value="{{ isset($invoiceData['grand_total']) ? (int) round((float) $invoiceData['grand_total']) : '' }}" placeholder="0">
                    </div>
                    <div class="col-md-8 d-flex align-items-end">
                        <div class="small text-muted" id="calcHint">Line total: ₹0</div>
                    </div>
                </div>
            </div>

            <div class="sehat-card mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h5 class="mb-0">Line items</h5>
                    <button type="button" class="btn btn-sehat-outline btn-sm" id="addPurchaseItem">
                        <i class="bi bi-plus-lg"></i> Add row
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table sehat-table align-middle mb-0" id="purchaseItemsTable">
                        <thead>
                            <tr>
                                <th style="min-width:160px">Medicine</th>
                                <th style="min-width:140px">Match / name</th>
                                <th style="min-width:90px">Batch</th>
                                <th style="min-width:110px">Expiry</th>
                                <th style="min-width:70px">Qty</th>
                                <th style="min-width:70px">Free</th>
                                <th style="min-width:90px">Rate</th>
                                <th style="min-width:80px">Disc %</th>
                                <th style="min-width:80px">GST %</th>
                                <th style="min-width:100px">Amount</th>
                                <th style="min-width:70px">New?</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="purchaseItemsBody"></tbody>
                    </table>
                </div>
                <p class="form-text mt-2 mb-0">Rows with low match confidence are highlighted. Tick “New?” to create a medicine on confirm.</p>
            </div>

            <div class="sehat-card mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $purchase->notes) }}</textarea>
            </div>

            <div class="sehat-form-actions">
                <a href="{{ route('tenant.medicine-purchases.index') }}" class="btn btn-sehat-ghost">Cancel</a>
                <button type="submit" class="btn btn-sehat-outline" id="btnSaveDraft">
                    <i class="bi bi-save"></i> Save Draft
                </button>
                <button type="button" class="btn btn-sehat-primary" id="btnConfirmPurchase">
                    <i class="bi bi-check2-circle"></i> Confirm Purchase
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .purchase-item-low { background: rgba(245, 158, 11, 0.12); }
    #purchaseItemsTable .form-control,
    #purchaseItemsTable .form-select { min-width: 70px; font-size: 0.875rem; }
    #purchaseItemsTable td { vertical-align: top; }
</style>
@endpush

@php
    $medicinesJson = $medicines->map(function ($m) {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'manufacturer' => $m->manufacturer,
            'pack_size' => $m->pack_size,
            'hsn_code' => $m->hsn_code,
        ];
    })->values();
@endphp
@push('scripts')
<script>
(function () {
  const medicines = @json($medicinesJson);
  const initialItems = @json($items);
  const body = document.getElementById('purchaseItemsBody');
  const form = document.getElementById('purchaseReviewForm');
  let rowIndex = 0;

  function medicineOptions(selectedId) {
    return medicines.map(m => {
      const sel = String(selectedId || '') === String(m.id) ? ' selected' : '';
      return `<option value="${m.id}"${sel}>${escapeHtml(m.name)}</option>`;
    }).join('');
  }

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
  }

  function calcLine(row) {
    const qty = Math.round(Number(row.querySelector('[data-field=quantity]')?.value || 0) || 0);
    const rate = Math.round(Number(row.querySelector('[data-field=purchase_rate]')?.value || 0) || 0);
    const disc = parseFloat(row.querySelector('[data-field=discount_percent]')?.value || 0) || 0;
    const amount = Math.round((qty * rate) * (1 - (disc / 100)));
    const amountInput = row.querySelector('[data-field=line_amount]');
    if (amountInput && document.activeElement !== amountInput) {
      amountInput.value = String(amount);
    }
    return amount;
  }

  function showLineTotal() {
    let total = 0;
    body.querySelectorAll('tr.purchase-item-row').forEach(row => {
      total += Math.round(Number(row.querySelector('[data-field=line_amount]')?.value || 0) || 0);
    });
    const hint = document.getElementById('calcHint');
    if (hint) hint.textContent = 'Line total: ₹' + total.toLocaleString('en-IN', { maximumFractionDigits: 0 });
  }

  function addRow(data = {}) {
    const idx = rowIndex++;
    const confidence = data.match_confidence != null ? parseInt(data.match_confidence, 10) : null;
    const low = confidence !== null && confidence < 70;
    const createChecked = data.create_medicine === true || data.create_medicine === 1 || data.create_medicine === '1' || (!data.medicine_id && data.medicine_name);
    const tr = document.createElement('tr');
    tr.className = 'purchase-item-row' + (low ? ' purchase-item-low' : '');
    tr.innerHTML = `
      <td>
        <input type="hidden" name="items[${idx}][serial_number]" value="${data.serial_number || (idx + 1)}">
        <input type="hidden" name="items[${idx}][match_confidence]" value="${confidence ?? ''}">
        <input name="items[${idx}][medicine_name]" class="form-control form-control-sm mb-1" data-field="medicine_name" value="${escapeHtml(data.medicine_name || '')}" placeholder="Name on bill" required>
        <input name="items[${idx}][hsn_code]" class="form-control form-control-sm mb-1" value="${escapeHtml(data.hsn_code || '')}" placeholder="HSN">
        <input name="items[${idx}][pack_size]" class="form-control form-control-sm mb-1" value="${escapeHtml(data.pack_size || '')}" placeholder="Pack">
        <input name="items[${idx}][manufacturer]" class="form-control form-control-sm" value="${escapeHtml(data.manufacturer || '')}" placeholder="Mfr">
      </td>
      <td>
        <select name="items[${idx}][medicine_id]" class="form-select form-select-sm js-select2" data-placeholder="Match medicine" data-allow-clear="true">
          <option value="">— Match —</option>
          ${medicineOptions(data.medicine_id)}
        </select>
        ${confidence !== null ? `<div class="small mt-1 ${low ? 'text-warning' : 'text-muted'}">Confidence: ${confidence}%</div>` : ''}
        <input type="number" step="1" min="0" name="items[${idx}][mrp]" class="form-control form-control-sm mt-1 js-amount" data-sehat-amount value="${escapeHtml(data.mrp != null && data.mrp !== '' ? Math.round(Number(data.mrp)) : '')}" placeholder="MRP">
      </td>
      <td><input name="items[${idx}][batch_number]" class="form-control form-control-sm" value="${escapeHtml(data.batch_number || '')}"></td>
      <td><input type="text" name="items[${idx}][expiry_date]" class="form-control form-control-sm js-datepicker" value="${escapeHtml(data.expiry_date || '')}" autocomplete="off" placeholder="DD-MM-YYYY"></td>
      <td><input type="number" min="0" name="items[${idx}][quantity]" class="form-control form-control-sm" data-field="quantity" value="${escapeHtml(data.quantity ?? 0)}"></td>
      <td><input type="number" min="0" name="items[${idx}][free_quantity]" class="form-control form-control-sm" value="${escapeHtml(data.free_quantity ?? 0)}"></td>
      <td><input type="number" step="1" min="0" name="items[${idx}][purchase_rate]" class="form-control form-control-sm js-amount" data-sehat-amount data-field="purchase_rate" value="${escapeHtml(data.purchase_rate != null && data.purchase_rate !== '' ? Math.round(Number(data.purchase_rate)) : '')}"></td>
      <td><input type="number" step="0.01" min="0" max="100" name="items[${idx}][discount_percent]" class="form-control form-control-sm" data-field="discount_percent" data-sehat-skip-amount value="${escapeHtml(data.discount_percent ?? 0)}"></td>
      <td><input type="number" step="0.01" min="0" max="100" name="items[${idx}][gst_percent]" class="form-control form-control-sm" data-sehat-skip-amount value="${escapeHtml(data.gst_percent ?? '')}"></td>
      <td><input type="number" step="1" min="0" name="items[${idx}][line_amount]" class="form-control form-control-sm js-amount" data-sehat-amount data-field="line_amount" value="${escapeHtml(data.line_amount != null && data.line_amount !== '' ? Math.round(Number(data.line_amount)) : '')}"></td>
      <td class="text-center">
        <input type="hidden" name="items[${idx}][create_medicine]" value="0">
        <input class="form-check-input" type="checkbox" name="items[${idx}][create_medicine]" value="1" ${createChecked ? 'checked' : ''} title="Create medicine">
      </td>
      <td>
        <button type="button" class="btn btn-sehat-icon btn-sehat-icon-danger remove-item" title="Remove"><i class="bi bi-trash"></i></button>
      </td>
    `;
    body.appendChild(tr);

    if (window.jQuery && jQuery.fn.select2) {
      jQuery(tr).find('.js-select2').select2({ width: '100%', theme: 'bootstrap-5', allowClear: true, placeholder: 'Match medicine' });
    }
    if (typeof window.initSehatDatepickers === 'function') {
      window.initSehatDatepickers(tr);
    } else if (window.jQuery && jQuery.fn.datepicker) {
      jQuery(tr).find('.js-datepicker').datepicker({ format: 'dd-mm-yyyy', autoclose: true });
    }
    if (window.SehatUI && typeof SehatUI.bindAmountFields === 'function') {
      SehatUI.bindAmountFields(tr);
    }

    tr.querySelectorAll('[data-field=quantity], [data-field=purchase_rate], [data-field=discount_percent]').forEach(el => {
      el.addEventListener('input', () => {
        calcLine(tr);
        showLineTotal();
      });
    });
    tr.querySelector('.remove-item')?.addEventListener('click', () => {
      if (window.jQuery) jQuery(tr).find('.js-select2').select2('destroy');
      tr.remove();
      showLineTotal();
    });

    showLineTotal();
  }

  document.getElementById('addPurchaseItem')?.addEventListener('click', () => addRow({ create_medicine: true }));

  initialItems.forEach(item => addRow(item));
  if (!initialItems.length) addRow({ create_medicine: true });

  function ensureCreateSupplierHidden() {
    const create = document.getElementById('createSupplier');
    if (!form || !create) return;
    let hidden = form.querySelector('input[name="create_supplier"][type="hidden"]');
    if (!create.checked) {
      if (!hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'create_supplier';
        form.appendChild(hidden);
      }
      hidden.value = '0';
    } else if (hidden) {
      hidden.remove();
    }
  }

  form?.addEventListener('submit', ensureCreateSupplierHidden);

  document.getElementById('btnConfirmPurchase')?.addEventListener('click', function () {
    if (!form) return;
    if (!window.confirm('Confirm this purchase? Stock and supplier ledger will be updated.')) return;
    ensureCreateSupplierHidden();
    form.action = @json(route('tenant.medicine-purchases.confirm', $purchase));
    const methodInput = form.querySelector('input[name="_method"]');
    if (methodInput) methodInput.remove();
    let saveFirst = form.querySelector('input[name="save_first"]');
    if (!saveFirst) {
      saveFirst = document.createElement('input');
      saveFirst.type = 'hidden';
      saveFirst.name = 'save_first';
      form.appendChild(saveFirst);
    }
    saveFirst.value = '1';
    form.submit();
  });
})();
</script>
@endpush
