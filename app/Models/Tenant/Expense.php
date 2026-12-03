<?php

namespace App\Models\Tenant;

use App\Models\Concerns\BelongsToFinancialYear;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends TenantModel
{
    use BelongsToFinancialYear;

    public const PAYMENT_MODES = [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'bank_transfer' => 'Bank transfer',
        'cheque' => 'Cheque',
        'online' => 'Online',
    ];

    protected $fillable = [
        'expense_number', 'expense_date', 'expense_category_id', 'title', 'amount',
        'payment_mode', 'payee_name', 'reference_number', 'notes', 'created_by',
        'financial_year',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paymentModeLabel(): string
    {
        return self::PAYMENT_MODES[$this->payment_mode] ?? ucfirst(str_replace('_', ' ', (string) $this->payment_mode));
    }
}
