<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('hsn_code', 32)->nullable()->after('manufacturer');
            $table->string('pack_size', 64)->nullable()->after('hsn_code');
            $table->decimal('gst_percent', 5, 2)->default(0)->after('pack_size');
            $table->decimal('mrp', 12, 2)->nullable()->after('price');
            $table->decimal('purchase_rate', 12, 2)->nullable()->after('mrp');
            $table->unsignedInteger('reorder_level')->default(10)->after('stock');
            $table->string('normalized_name')->nullable()->after('name')->index();
        });

        Schema::create('medicine_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('gst_number', 32)->nullable()->index();
            $table->string('drug_license_number', 64)->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->decimal('total_purchases', 14, 2)->default(0);
            $table->decimal('total_payments', 14, 2)->default(0);
            $table->decimal('outstanding_balance', 14, 2)->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('medicine_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->nullable()->constrained('medicine_suppliers')->nullOnDelete();
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date')->nullable();
            $table->string('invoice_type', 50)->default('tax_invoice');
            $table->string('customer_name')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('total_discount', 14, 2)->default(0);
            $table->decimal('gst_amount', 14, 2)->default(0);
            $table->decimal('cgst', 14, 2)->default(0);
            $table->decimal('sgst', 14, 2)->default(0);
            $table->decimal('round_off', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('outstanding_amount', 14, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->string('payment_terms')->nullable();
            $table->enum('status', ['draft', 'confirmed', 'cancelled'])->default('draft');
            $table->string('document_path')->nullable();
            $table->string('document_original_name')->nullable();
            $table->string('document_mime')->nullable();
            $table->json('extracted_data')->nullable();
            $table->json('extraction_meta')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('totals_mismatch')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_date', 'status']);
            $table->index(['supplier_id', 'invoice_number'], 'medicine_purchases_supplier_invoice_index');
        });

        Schema::create('medicine_purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_purchase_id')->constrained('medicine_purchases')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->unsignedInteger('serial_number')->nullable();
            $table->string('medicine_name');
            $table->string('hsn_code', 32)->nullable();
            $table->string('pack_size', 64)->nullable();
            $table->string('manufacturer')->nullable();
            $table->decimal('mrp', 12, 2)->nullable();
            $table->string('batch_number', 64)->nullable();
            $table->date('expiry_date')->nullable();
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('free_quantity')->default(0);
            $table->decimal('purchase_rate', 12, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('gst_percent', 5, 2)->default(0);
            $table->decimal('line_amount', 14, 2)->default(0);
            $table->boolean('create_medicine')->default(false);
            $table->unsignedTinyInteger('match_confidence')->nullable();
            $table->timestamps();
        });

        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('medicine_suppliers')->nullOnDelete();
            $table->foreignId('medicine_purchase_item_id')->nullable()->constrained('medicine_purchase_items')->nullOnDelete();
            $table->string('batch_number', 64);
            $table->date('expiry_date')->nullable();
            $table->decimal('mrp', 12, 2)->nullable();
            $table->decimal('purchase_rate', 12, 2)->nullable();
            $table->unsignedInteger('quantity_available')->default(0);
            $table->unsignedInteger('quantity_purchased')->default(0);
            $table->enum('status', ['active', 'exhausted', 'expired'])->default('active');
            $table->timestamps();

            $table->unique(['medicine_id', 'batch_number'], 'medicine_batches_medicine_batch_unique');
            $table->index('expiry_date');
        });

        Schema::create('medicine_stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->foreignId('medicine_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->string('type', 40);
            $table->integer('quantity');
            $table->unsignedInteger('quantity_before')->default(0);
            $table->unsignedInteger('quantity_after')->default(0);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
            $table->index(['medicine_id', 'created_at']);
        });

        Schema::create('medicine_supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('medicine_suppliers')->cascadeOnDelete();
            $table->foreignId('medicine_purchase_id')->nullable()->constrained('medicine_purchases')->nullOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->enum('payment_mode', ['cash', 'bank_transfer', 'upi', 'cheque'])->default('cash');
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('medicine_supplier_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('medicine_suppliers')->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('entry_type', 40);
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->decimal('balance_after', 14, 2)->default(0);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_id', 'entry_date']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('medicine_purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('medicine_suppliers')->cascadeOnDelete();
            $table->foreignId('medicine_purchase_id')->nullable()->constrained('medicine_purchases')->nullOnDelete();
            $table->string('return_number');
            $table->date('return_date');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'confirmed', 'cancelled'])->default('confirmed');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['supplier_id', 'return_number']);
        });

        Schema::create('medicine_purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('medicine_purchase_return_id');
            $table->foreign('medicine_purchase_return_id', 'mpri_return_id_fk')
                ->references('id')->on('medicine_purchase_returns')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->foreignId('medicine_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });

        // Backfill normalized names for fuzzy medicine matching on existing rows.
        $medicines = DB::connection('tenant')->table('medicines')->select('id', 'name')->get();
        foreach ($medicines as $medicine) {
            $normalized = mb_strtolower(trim((string) $medicine->name));
            $normalized = preg_replace('/[^a-z0-9]+/u', ' ', $normalized) ?: '';
            $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?: '');
            DB::connection('tenant')->table('medicines')
                ->where('id', $medicine->id)
                ->update(['normalized_name' => $normalized]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_purchase_return_items');
        Schema::dropIfExists('medicine_purchase_returns');
        Schema::dropIfExists('medicine_supplier_ledger');
        Schema::dropIfExists('medicine_supplier_payments');
        Schema::dropIfExists('medicine_stock_transactions');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('medicine_purchase_items');
        Schema::dropIfExists('medicine_purchases');
        Schema::dropIfExists('medicine_suppliers');

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn([
                'hsn_code', 'pack_size', 'gst_percent', 'mrp', 'purchase_rate',
                'reorder_level', 'normalized_name',
            ]);
        });
    }
};
