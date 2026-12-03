<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinic_settings')) {
            Schema::create('clinic_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('financial_year');
                $table->timestamps();
            });
        }

        $current = now()->month >= 4 ? (int) now()->year : (int) now()->year - 1;

        if (DB::table('clinic_settings')->count() === 0) {
            DB::table('clinic_settings')->insert([
                'financial_year' => $current,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $dated = [
            'patients' => 'registration_date',
            'prescriptions' => 'prescribed_date',
            'medical_histories' => 'visit_date',
            'medicine_purchases' => 'invoice_date',
            'medicine_purchase_returns' => 'return_date',
            'medicine_supplier_payments' => 'payment_date',
            'medicine_supplier_ledger' => 'entry_date',
        ];

        foreach ($dated as $table => $dateColumn) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $this->addYearColumn($table);
            $this->backfill($table, $dateColumn, $current);
        }

        if (Schema::hasTable('medicine_stock_transactions')) {
            $this->addYearColumn('medicine_stock_transactions');
            $this->backfill('medicine_stock_transactions', 'created_at', $current);
        }
    }

    public function down(): void
    {
        foreach ([
            'patients',
            'prescriptions',
            'medical_histories',
            'medicine_purchases',
            'medicine_purchase_returns',
            'medicine_supplier_payments',
            'medicine_supplier_ledger',
            'medicine_stock_transactions',
        ] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'financial_year')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('financial_year');
                });
            }
        }

        Schema::dropIfExists('clinic_settings');
    }

    protected function addYearColumn(string $table): void
    {
        if (Schema::hasColumn($table, 'financial_year')) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) {
            $blueprint->unsignedSmallInteger('financial_year')->default(2000)->index();
        });
    }

    protected function backfill(string $table, string $dateColumn, int $fallback): void
    {
        $dateExpr = '`'.$dateColumn.'`';

        DB::statement("
            UPDATE `{$table}`
            SET `financial_year` = CASE
                WHEN {$dateExpr} IS NULL THEN {$fallback}
                WHEN MONTH({$dateExpr}) >= 4 THEN YEAR({$dateExpr})
                ELSE YEAR({$dateExpr}) - 1
            END
        ");
    }
};
