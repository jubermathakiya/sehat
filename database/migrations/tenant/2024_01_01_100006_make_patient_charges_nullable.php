<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE patients MODIFY charges DECIMAL(10, 2) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        DB::table('patients')->whereNull('charges')->update(['charges' => 0]);
        DB::statement('ALTER TABLE patients MODIFY charges DECIMAL(10, 2) NOT NULL DEFAULT 0.00');
    }
};
