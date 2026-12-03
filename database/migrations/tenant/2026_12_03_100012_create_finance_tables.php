<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('patients', 'total_paid')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->decimal('total_paid', 14, 2)->default(0)->after('charges');
            });
        }

        if (! Schema::hasColumn('patients', 'outstanding_balance')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->decimal('outstanding_balance', 14, 2)->default(0)->after('total_paid');
            });
        }

        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();

                $table->unique('name');
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('expense_number', 40)->unique();
                $table->date('expense_date');
                $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
                $table->string('title');
                $table->decimal('amount', 14, 2);
                $table->enum('payment_mode', ['cash', 'bank_transfer', 'upi', 'cheque', 'online'])->default('cash');
                $table->string('payee_name')->nullable();
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('financial_year')->default(2000)->index();
                $table->timestamps();

                $table->index(['expense_date', 'expense_category_id']);
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->string('payment_number', 40)->unique();
                $table->date('payment_date');
                $table->enum('source_type', ['patient', 'company', 'contractor', 'other']);
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('contractor_id')->nullable()->constrained('contractors')->nullOnDelete();
                $table->string('payer_name')->nullable();
                $table->decimal('amount', 14, 2);
                $table->decimal('allocated_amount', 14, 2)->default(0);
                $table->enum('payment_mode', ['cash', 'bank_transfer', 'upi', 'cheque', 'online'])->default('cash');
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('financial_year')->default(2000)->index();
                $table->timestamps();

                $table->index(['payment_date', 'source_type']);
                $table->index(['company_id', 'payment_date']);
                $table->index(['contractor_id', 'payment_date']);
            });
        }

        if (! Schema::hasTable('payment_allocations')) {
            Schema::create('payment_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->decimal('amount', 14, 2);
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->index(['patient_id', 'payment_id']);
            });
        }

        if (! Schema::hasTable('patient_ledgers')) {
            Schema::create('patient_ledgers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->date('entry_date');
                $table->string('entry_type', 40);
                $table->decimal('debit', 14, 2)->default(0);
                $table->decimal('credit', 14, 2)->default(0);
                $table->decimal('balance_after', 14, 2)->default(0);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('financial_year')->default(2000)->index();
                $table->timestamps();

                $table->index(['patient_id', 'entry_date']);
                $table->index(['reference_type', 'reference_id']);
            });
        }

        $this->seedDefaultCategories();
        $this->backfillPatientBalances();
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_ledgers');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');

        $columns = collect(['total_paid', 'outstanding_balance'])
            ->filter(fn (string $column) => Schema::hasColumn('patients', $column))
            ->values()
            ->all();

        if ($columns !== []) {
            Schema::table('patients', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    protected function seedDefaultCategories(): void
    {
        $now = now();
        $categories = [
            'Rent',
            'Utilities',
            'Salaries',
            'Medical Supplies',
            'Maintenance',
            'Transport',
            'Office Supplies',
            'Marketing',
            'Professional Fees',
            'Other',
        ];

        foreach ($categories as $name) {
            if (DB::table('expense_categories')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('expense_categories')->insert([
                'name' => $name,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    protected function backfillPatientBalances(): void
    {
        if (! Schema::hasTable('patient_ledgers')) {
            return;
        }

        // Skip if ledgers were already seeded.
        if (DB::table('patient_ledgers')->exists()) {
            return;
        }

        $patients = DB::table('patients')
            ->select('id', 'charges', 'payment_status', 'registration_date', 'financial_year', 'created_at')
            ->get();

        $now = now();

        foreach ($patients as $patient) {
            $charges = round((float) ($patient->charges ?? 0), 2);
            $isPaid = ($patient->payment_status ?? 'unpaid') === 'paid';
            $totalPaid = $isPaid ? $charges : 0;
            $outstanding = $isPaid ? 0 : $charges;

            DB::table('patients')
                ->where('id', $patient->id)
                ->update([
                    'total_paid' => $totalPaid,
                    'outstanding_balance' => $outstanding,
                ]);

            if ($charges <= 0) {
                continue;
            }

            $entryDate = $patient->registration_date
                ?: ($patient->created_at ? substr((string) $patient->created_at, 0, 10) : $now->toDateString());
            $fy = (int) ($patient->financial_year ?: 2000);

            DB::table('patient_ledgers')->insert([
                'patient_id' => $patient->id,
                'entry_date' => $entryDate,
                'entry_type' => 'charge',
                'debit' => $charges,
                'credit' => 0,
                'balance_after' => $charges,
                'reference_type' => null,
                'reference_id' => null,
                'description' => 'Opening charge (migrated)',
                'created_by' => null,
                'financial_year' => $fy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($isPaid) {
                DB::table('patient_ledgers')->insert([
                    'patient_id' => $patient->id,
                    'entry_date' => $entryDate,
                    'entry_type' => 'payment',
                    'debit' => 0,
                    'credit' => $charges,
                    'balance_after' => 0,
                    'reference_type' => null,
                    'reference_id' => null,
                    'description' => 'Opening payment (migrated)',
                    'created_by' => null,
                    'financial_year' => $fy,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
