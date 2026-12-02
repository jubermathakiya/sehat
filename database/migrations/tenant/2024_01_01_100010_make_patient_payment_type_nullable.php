<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE patients MODIFY payment_type ENUM('cash','online') NULL DEFAULT NULL");
    }

    public function down(): void
    {
        DB::table('patients')->whereNull('payment_type')->update(['payment_type' => 'cash']);
        DB::statement("ALTER TABLE patients MODIFY payment_type ENUM('cash','online') NOT NULL DEFAULT 'cash'");
    }
};
