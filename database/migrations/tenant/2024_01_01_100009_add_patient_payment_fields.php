<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'payment_status')) {
                $table->enum('payment_status', ['paid', 'unpaid'])
                    ->default('unpaid')
                    ->after('charges');
            }

            if (! Schema::hasColumn('patients', 'payment_type')) {
                $table->enum('payment_type', ['cash', 'online'])
                    ->default('cash')
                    ->after('payment_status');
            }
        });

        // Local patients (no company, no contractor) default to paid.
        DB::table('patients')
            ->whereNull('company_id')
            ->whereNull('contractor_id')
            ->update(['payment_status' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'payment_type')) {
                $table->dropColumn('payment_type');
            }

            if (Schema::hasColumn('patients', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
        });
    }
};
