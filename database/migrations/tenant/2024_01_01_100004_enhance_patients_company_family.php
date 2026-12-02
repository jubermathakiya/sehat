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
            if (! Schema::hasColumn('patients', 'company_id')) {
                $table->foreignId('company_id')
                    ->nullable()
                    ->after('allergies')
                    ->constrained('companies')
                    ->nullOnDelete();
            }
        });

        // Map legacy relation values before altering the enum.
        DB::table('patients')->where('family_relation', 'self')->update(['family_relation' => 'other']);
        DB::table('patients')->where('family_relation', 'spouse')->update(['family_relation' => 'other']);
        DB::table('patients')->where('family_relation', 'child')->update(['family_relation' => 'other']);
        DB::table('patients')->where('family_relation', 'parent')->update(['family_relation' => 'other']);
        DB::table('patients')->where('family_relation', 'sibling')->update(['family_relation' => 'other']);

        DB::statement("ALTER TABLE patients MODIFY family_relation ENUM('wife','husband','son','daughter','father','mother','other') NULL DEFAULT NULL");

        // Heads of family have no parent relation.
        DB::table('patients')->whereNull('parent_patient_id')->update(['family_relation' => null]);

        // Backfill company from contractor pivot when possible.
        if (Schema::hasColumn('patients', 'company_id')) {
            $rows = DB::table('patients')
                ->whereNull('company_id')
                ->whereNotNull('contractor_id')
                ->get(['id', 'contractor_id']);

            foreach ($rows as $row) {
                $companyId = DB::table('company_contractor')
                    ->where('contractor_id', $row->contractor_id)
                    ->value('company_id');

                if ($companyId) {
                    DB::table('patients')->where('id', $row->id)->update(['company_id' => $companyId]);
                }
            }
        }
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE patients MODIFY family_relation ENUM('self','spouse','child','parent','sibling','other') NOT NULL DEFAULT 'self'");

        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'company_id')) {
                $table->dropConstrainedForeignId('company_id');
            }
        });
    }
};
