<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Convert monetary amount columns to whole-rupee integers (no decimals).
 * Percent/rate columns are intentionally left as decimals.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->roundAndConvert('patients', [
            'charges' => 'BIGINT UNSIGNED NULL',
            'total_paid' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'outstanding_balance' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
        ]);

        $this->roundAndConvert('payments', [
            'amount' => 'BIGINT UNSIGNED NOT NULL',
            'allocated_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
        ]);

        if (Schema::hasTable('payment_allocations')) {
            $this->roundAndConvert('payment_allocations', [
                'amount' => 'BIGINT UNSIGNED NOT NULL',
            ]);
        }

        if (Schema::hasTable('expenses')) {
            $this->roundAndConvert('expenses', [
                'amount' => 'BIGINT UNSIGNED NOT NULL',
            ]);
        }

        if (Schema::hasTable('patient_ledgers')) {
            $this->roundAndConvert('patient_ledgers', [
                'debit' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'credit' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'balance_after' => 'BIGINT NOT NULL DEFAULT 0',
            ]);
        }

        if (Schema::hasTable('medicine_supplier_payments')) {
            $this->roundAndConvert('medicine_supplier_payments', [
                'amount' => 'BIGINT UNSIGNED NOT NULL',
            ]);
        }

        if (Schema::hasTable('medicine_suppliers')) {
            $this->roundAndConvert('medicine_suppliers', [
                'opening_balance' => 'BIGINT NOT NULL DEFAULT 0',
                'total_purchases' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'total_payments' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'outstanding_balance' => 'BIGINT NOT NULL DEFAULT 0',
            ]);
        }

        if (Schema::hasTable('medicines')) {
            $this->roundAndConvert('medicines', [
                'price' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'mrp' => 'BIGINT UNSIGNED NULL',
                'purchase_rate' => 'BIGINT UNSIGNED NULL',
            ]);
        }

        if (Schema::hasTable('medicine_supplier_ledgers')) {
            $this->roundAndConvert('medicine_supplier_ledgers', [
                'debit' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'credit' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'balance_after' => 'BIGINT NOT NULL DEFAULT 0',
            ]);
        }

        if (Schema::hasTable('medicine_purchases')) {
            $this->roundAndConvert('medicine_purchases', [
                'subtotal' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'total_discount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'gst_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'cgst' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'sgst' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'round_off' => 'BIGINT NOT NULL DEFAULT 0',
                'grand_total' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'paid_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'outstanding_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            ]);
        }

        if (Schema::hasTable('medicine_purchase_items')) {
            $this->roundAndConvert('medicine_purchase_items', [
                'mrp' => 'BIGINT UNSIGNED NULL',
                'purchase_rate' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'line_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            ]);
        }

        if (Schema::hasTable('medicine_purchase_returns')) {
            $this->roundAndConvert('medicine_purchase_returns', [
                'total_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            ]);
        }

        if (Schema::hasTable('medicine_purchase_return_items')) {
            $this->roundAndConvert('medicine_purchase_return_items', [
                'rate' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
                'amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            ]);
        }
    }

    public function down(): void
    {
        // Irreversible without losing the integer-only contract; leave as integers.
    }

    /**
     * @param  array<string, string>  $columns  column => MySQL type clause
     */
    protected function roundAndConvert(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column => $type) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::statement("UPDATE `{$table}` SET `{$column}` = ROUND(COALESCE(`{$column}`, 0))");
            DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$type}");
        }
    }
};
