<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('patients')->where('gender', 'other')->update(['gender' => 'child']);
        DB::statement("ALTER TABLE patients MODIFY gender ENUM('male','female','child') NULL DEFAULT NULL");
    }

    public function down(): void
    {
        DB::table('patients')->where('gender', 'child')->update(['gender' => 'other']);
        DB::statement("ALTER TABLE patients MODIFY gender ENUM('male','female','other') NULL DEFAULT NULL");
    }
};
