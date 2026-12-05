<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('tenant')->hasTable('payments')) {
            return;
        }

        Schema::connection('tenant')->table('payments', function (Blueprint $table) {
            if (! Schema::connection('tenant')->hasColumn('payments', 'coverage_month')) {
                $table->date('coverage_month')->nullable()->after('payment_date');
                $table->index(['company_id', 'coverage_month']);
                $table->index(['contractor_id', 'coverage_month']);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::connection('tenant')->hasTable('payments')) {
            return;
        }

        Schema::connection('tenant')->table('payments', function (Blueprint $table) {
            if (Schema::connection('tenant')->hasColumn('payments', 'coverage_month')) {
                $table->dropColumn('coverage_month');
            }
        });
    }
};
