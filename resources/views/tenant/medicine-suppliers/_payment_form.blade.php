@php
    $purchases = $purchases ?? collect();
@endphp
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST"
                  action="{{ route('tenant.medicine-suppliers.payments.store', $supplier) }}"
                  data-sehat-ajax
                  data-sehat-validate
                  data-sehat-redirect="{{ route('tenant.medicine-suppliers.show', $supplier) }}"
                  data-loading-text="Saving…">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">Record payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Payment date <span class="text-danger">*</span></label>
                            <input type="text" name="payment_date" class="form-control js-datepicker" value="{{ sehat_date_input(old('payment_date', now())) }}" data-sehat-required autocomplete="off" placeholder="DD-MM-YYYY">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="1" name="amount" class="form-control js-amount" data-sehat-amount value="{{ old('amount') }}" data-sehat-required placeholder="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mode <span class="text-danger">*</span></label>
                            <select name="payment_mode" class="form-select js-select2" data-sehat-required data-placeholder="Select mode" data-allow-clear="false">
                                <option value="cash" @selected(old('payment_mode', 'cash') === 'cash')>Cash</option>
                                <option value="bank_transfer" @selected(old('payment_mode') === 'bank_transfer')>Bank transfer</option>
                                <option value="cheque" @selected(old('payment_mode') === 'cheque')>Cheque</option>
                                <option value="online" @selected(old('payment_mode') === 'online')>Online</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reference</label>
                            <input name="reference_number" class="form-control" value="{{ old('reference_number') }}" maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Link to invoice (optional)</label>
                            <select name="medicine_purchase_id" class="form-select js-select2" data-placeholder="General payment" data-allow-clear="true">
                                <option value="">General payment</option>
                                @foreach($purchases as $purchase)
                                    <option value="{{ $purchase->id }}" @selected((string) old('medicine_purchase_id') === (string) $purchase->id)>
                                        {{ $purchase->invoice_number ?: '#'.$purchase->id }}
                                        — ₹{{ number_format((float) $purchase->outstanding_amount, 2) }} due
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer sehat-form-actions mb-0">
                    <button type="button" class="btn btn-sehat-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sehat-primary">Save payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
