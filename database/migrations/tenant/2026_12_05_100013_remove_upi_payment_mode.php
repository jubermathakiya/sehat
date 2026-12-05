<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->migrateUpiToOnline('payments');
        $this->migrateUpiToOnline('expenses');
        $this->migrateUpiToOnline('medicine_supplier_payments');

        $this->rewriteEnum('payments', ['cash', 'bank_transfer', 'cheque', 'online']);
        $this->rewriteEnum('expenses', ['cash', 'bank_transfer', 'cheque', 'online']);
        $this->rewriteEnum('medicine_supplier_payments', ['cash', 'bank_transfer', 'cheque', 'online']);
    }

    public function down(): void
    {
        $this->rewriteEnum('payments', ['cash', 'bank_transfer', 'upi', 'cheque', 'online']);
        $this->rewriteEnum('expenses', ['cash', 'bank_transfer', 'upi', 'cheque', 'online']);
        $this->rewriteEnum('medicine_supplier_payments', ['cash', 'bank_transfer', 'upi', 'cheque']);
    }

    protected function migrateUpiToOnline(string $table): void
    {
        if (! Schema::connection('tenant')->hasTable($table)) {
            return;
        }

        if (! Schema::connection('tenant')->hasColumn($table, 'payment_mode')) {
            return;
        }

        DB::connection('tenant')
            ->table($table)
            ->where('payment_mode', 'upi')
            ->update(['payment_mode' => 'online']);
    }

    /**
     * @param  list<string>  $values
     */
    protected function rewriteEnum(string $table, array $values): void
    {
        if (! Schema::connection('tenant')->hasTable($table)) {
            return;
        }

        if (! Schema::connection('tenant')->hasColumn($table, 'payment_mode')) {
            return;
        }

        $enum = collect($values)
            ->map(fn (string $value) => "'".str_replace("'", "''", $value)."'")
            ->implode(',');

        DB::connection('tenant')->statement(
            "ALTER TABLE `{$table}` MODIFY `payment_mode` ENUM({$enum}) NOT NULL DEFAULT 'cash'"
        );
    }
};
