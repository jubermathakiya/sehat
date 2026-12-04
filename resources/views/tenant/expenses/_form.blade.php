@php
    $expense = $expense ?? null;
    $mode = $mode ?? ($expense ? 'edit' : 'create');
@endphp
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Expense date <span class="text-danger">*</span></label>
        <input type="text" name="expense_date" class="form-control js-datepicker" value="{{ old('expense_date', optional($expense?->expense_date)->toDateString() ?? now()->toDateString()) }}" data-sehat-required autocomplete="off" placeholder="YYYY-MM-DD">
    </div>
    <div class="col-md-4">
        <label class="form-label">Category</label>
        <select name="expense_category_id" class="form-select js-select2" data-placeholder="Select category" data-allow-clear="true">
            <option value="">Uncategorized</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('expense_category_id', $expense?->expense_category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Payment mode <span class="text-danger">*</span></label>
        <select name="payment_mode" class="form-select js-select2" data-sehat-required data-placeholder="Select mode" data-allow-clear="false">
            @foreach(\App\Models\Tenant\Expense::PAYMENT_MODES as $value => $label)
                <option value="{{ $value }}" @selected(old('payment_mode', $expense?->payment_mode ?? 'cash') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8">
        <label class="form-label">Title <span class="text-danger">*</span></label>
        <input name="title" class="form-control" value="{{ old('title', $expense?->title) }}" data-sehat-required maxlength="150">
    </div>
    <div class="col-md-4">
        <label class="form-label">Amount <span class="text-danger">*</span></label>
        <input type="number" step="1" min="1" name="amount" class="form-control js-amount" data-sehat-amount value="{{ old('amount', $expense?->amount !== null ? (int) $expense->amount : '') }}" data-sehat-required placeholder="0">
    </div>
    <div class="col-md-6">
        <label class="form-label">Payee</label>
        <input name="payee_name" class="form-control" value="{{ old('payee_name', $expense?->payee_name) }}" maxlength="150">
    </div>
    <div class="col-md-6">
        <label class="form-label">Reference</label>
        <input name="reference_number" class="form-control" value="{{ old('reference_number', $expense?->reference_number) }}" maxlength="255">
    </div>
    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2" maxlength="1000">{{ old('notes', $expense?->notes) }}</textarea>
    </div>
</div>
