<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropForeignKeysOnColumns('prescriptions', ['appointment_id', 'doctor_id']);
        $this->dropForeignKeysOnColumns('medical_histories', ['doctor_id']);

        if (Schema::hasTable('prescriptions')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $columns = collect(['appointment_id', 'doctor_id'])
                    ->filter(fn ($column) => Schema::hasColumn('prescriptions', $column))
                    ->values()
                    ->all();

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('medical_histories') && Schema::hasColumn('medical_histories', 'doctor_id')) {
            Schema::table('medical_histories', function (Blueprint $table) {
                $table->dropColumn('doctor_id');
            });
        }

        Schema::dropIfExists('appointments');
        Schema::dropIfExists('doctor_schedules');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('specializations');

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->whereIn('slug', [
                'doctors.manage',
                'appointments.manage',
            ])->delete();
        }

        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('slug', 'doctor')->delete();
        }
    }

    public function down(): void
    {
        // Intentionally empty — doctors/appointments modules are retired.
    }

    protected function dropForeignKeysOnColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $database = Schema::getConnection()->getDatabaseName();
        $placeholders = implode(',', array_fill(0, count($columns), '?'));

        $constraints = DB::select(
            "SELECT DISTINCT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME IN ({$placeholders})
               AND REFERENCED_TABLE_NAME IS NOT NULL",
            array_merge([$database, $table], $columns)
        );

        foreach ($constraints as $constraint) {
            $name = $constraint->CONSTRAINT_NAME;
            Schema::table($table, function (Blueprint $blueprint) use ($name) {
                $blueprint->dropForeign($name);
            });
        }
    }
};
