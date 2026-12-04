<?php

namespace App\Services\Tenant\Medicine;

use App\Models\Tenant\AuditLog;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicinePurchase;
use App\Models\Tenant\MedicinePurchaseItem;
use App\Models\Tenant\MedicineStockTransaction;
use App\Support\Amount;
use App\Support\MedicineNameMatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseConfirmationService
{
    public function __construct(
        protected StockLedgerService $stockLedger,
        protected SupplierAccountService $supplierAccounts,
        protected MedicineNameMatcher $matcher,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveDraft(MedicinePurchase $purchase, array $payload, ?int $userId = null): MedicinePurchase
    {
        return DB::connection('tenant')->transaction(function () use ($purchase, $payload, $userId) {
            if ($purchase->isConfirmed()) {
                throw ValidationException::withMessages([
                    'status' => 'Confirmed purchases cannot be edited as drafts.',
                ]);
            }

            $supplierData = $payload['supplier'] ?? [];
            $createSupplier = (bool) ($payload['create_supplier'] ?? true);
            $supplierId = $payload['supplier_id'] ?? null;

            if ($supplierId) {
                $purchase->supplier_id = (int) $supplierId;
                if (! empty($supplierData)) {
                    $this->supplierAccounts->findOrCreateFromBill($supplierData, false);
                }
            } else {
                $supplier = $this->supplierAccounts->findOrCreateFromBill($supplierData, $createSupplier);
                $purchase->supplier_id = $supplier?->id;
            }

            $invoice = $payload['invoice'] ?? [];
            $items = $payload['items'] ?? [];

            $calculatedSubtotal = 0;
            foreach ($items as $item) {
                $qty = (int) ($item['quantity'] ?? 0);
                $rate = Amount::cast($item['purchase_rate'] ?? 0);
                $disc = (float) ($item['discount_percent'] ?? 0);
                $line = isset($item['line_amount']) && $item['line_amount'] !== '' && $item['line_amount'] !== null
                    ? Amount::cast($item['line_amount'])
                    : Amount::cast(($qty * $rate) * (1 - ($disc / 100)));
                $calculatedSubtotal += $line;
            }

            $grandTotal = Amount::cast($invoice['grand_total'] ?? 0);
            $gst = Amount::cast($invoice['gst_amount'] ?? 0);
            $discount = Amount::cast($invoice['total_discount'] ?? 0);
            $roundOff = Amount::cast($invoice['round_off'] ?? 0);
            $subtotal = Amount::cast($invoice['subtotal'] ?? $calculatedSubtotal);

            $expected = $subtotal - $discount + $gst + $roundOff;
            $mismatch = abs($expected - $grandTotal) > 1
                && abs($calculatedSubtotal - $subtotal) > 1;

            if ($purchase->supplier_id && ! empty($invoice['invoice_number'])) {
                $duplicate = MedicinePurchase::allFinancialYears()
                    ->where('supplier_id', $purchase->supplier_id)
                    ->where('invoice_number', $invoice['invoice_number'])
                    ->where('id', '!=', $purchase->id)
                    ->where('status', '!=', 'cancelled')
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'invoice_number' => 'A purchase with this supplier and invoice number already exists.',
                    ]);
                }
            }

            $purchase->fill([
                'invoice_number' => $invoice['invoice_number'] ?? null,
                'invoice_date' => $invoice['invoice_date'] ?? null,
                'invoice_type' => $invoice['invoice_type'] ?? 'tax_invoice',
                'customer_name' => $invoice['customer_name'] ?? null,
                'subtotal' => $subtotal,
                'total_discount' => $discount,
                'gst_amount' => $gst,
                'cgst' => Amount::cast($invoice['cgst'] ?? 0),
                'sgst' => Amount::cast($invoice['sgst'] ?? 0),
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'outstanding_amount' => $grandTotal,
                'payment_status' => 'unpaid',
                'payment_terms' => $invoice['payment_terms'] ?? null,
                'notes' => $payload['notes'] ?? $purchase->notes,
                'totals_mismatch' => $mismatch || abs($calculatedSubtotal - $subtotal) > 1,
                'extracted_data' => [
                    'supplier' => $supplierData,
                    'invoice' => $invoice,
                    'items' => $items,
                    'calculated_subtotal' => $calculatedSubtotal,
                ],
                'status' => 'draft',
            ]);

            if (! $purchase->created_by) {
                $purchase->created_by = $userId;
            }

            $purchase->save();

            $purchase->items()->delete();

            foreach (array_values($items) as $index => $item) {
                $name = trim((string) ($item['medicine_name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $medicineId = $item['medicine_id'] ?? null;
                $createMedicine = (bool) ($item['create_medicine'] ?? false);
                $confidence = $item['match_confidence'] ?? null;

                if (! $medicineId) {
                    $match = $this->matcher->match($name);
                    $medicineId = $match['medicine']?->id;
                    $confidence = $match['confidence'];
                    if (! $medicineId) {
                        $createMedicine = true;
                    }
                }

                $qty = (int) ($item['quantity'] ?? 0);
                $rate = Amount::cast($item['purchase_rate'] ?? 0);
                $disc = (float) ($item['discount_percent'] ?? 0);
                $line = isset($item['line_amount']) && $item['line_amount'] !== '' && $item['line_amount'] !== null
                    ? Amount::cast($item['line_amount'])
                    : Amount::cast(($qty * $rate) * (1 - ($disc / 100)));

                MedicinePurchaseItem::create([
                    'medicine_purchase_id' => $purchase->id,
                    'medicine_id' => $medicineId,
                    'serial_number' => (int) ($item['serial_number'] ?? ($index + 1)),
                    'medicine_name' => $name,
                    'hsn_code' => $item['hsn_code'] ?? null,
                    'pack_size' => $item['pack_size'] ?? null,
                    'manufacturer' => $item['manufacturer'] ?? null,
                    'mrp' => isset($item['mrp']) && $item['mrp'] !== '' && $item['mrp'] !== null
                        ? Amount::cast($item['mrp'])
                        : null,
                    'batch_number' => $item['batch_number'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'quantity' => $qty,
                    'free_quantity' => (int) ($item['free_quantity'] ?? 0),
                    'purchase_rate' => $rate,
                    'discount_percent' => $disc,
                    'gst_percent' => (float) ($item['gst_percent'] ?? 0),
                    'line_amount' => $line,
                    'create_medicine' => $createMedicine && ! $medicineId,
                    'match_confidence' => $confidence,
                ]);
            }

            return $purchase->fresh(['items', 'supplier']);
        });
    }

    public function confirm(MedicinePurchase $purchase, ?int $userId = null): MedicinePurchase
    {
        return DB::connection('tenant')->transaction(function () use ($purchase, $userId) {
            $purchase = MedicinePurchase::query()->lockForUpdate()->with(['items', 'supplier'])->findOrFail($purchase->id);

            if ($purchase->isConfirmed()) {
                throw ValidationException::withMessages(['status' => 'Purchase is already confirmed.']);
            }

            if (! $purchase->supplier_id) {
                throw ValidationException::withMessages(['supplier_id' => 'Supplier is required before confirmation.']);
            }

            if (! $purchase->invoice_number || ! $purchase->invoice_date) {
                throw ValidationException::withMessages([
                    'invoice_number' => 'Invoice number and date are required before confirmation.',
                ]);
            }

            if ($purchase->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'At least one medicine item is required.']);
            }

            $duplicate = MedicinePurchase::allFinancialYears()
                ->where('supplier_id', $purchase->supplier_id)
                ->where('invoice_number', $purchase->invoice_number)
                ->where('id', '!=', $purchase->id)
                ->where('status', 'confirmed')
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'invoice_number' => 'Duplicate confirmed invoice for this supplier.',
                ]);
            }

            foreach ($purchase->items as $item) {
                $medicine = $item->medicine;

                if (! $medicine && $item->create_medicine) {
                    $medicine = Medicine::create([
                        'name' => $item->medicine_name,
                        'manufacturer' => $item->manufacturer,
                        'hsn_code' => $item->hsn_code,
                        'pack_size' => $item->pack_size,
                        'gst_percent' => $item->gst_percent,
                        'unit' => $item->pack_size,
                        'mrp' => $item->mrp,
                        'purchase_rate' => $item->purchase_rate,
                        'price' => $item->mrp ?? $item->purchase_rate ?? 0,
                        'stock' => 0,
                        'status' => 'active',
                    ]);
                    $item->medicine_id = $medicine->id;
                    $item->create_medicine = false;
                    $item->save();
                }

                if (! $medicine) {
                    throw ValidationException::withMessages([
                        'items' => "Medicine \"{$item->medicine_name}\" is not linked. Create or match it before confirming.",
                    ]);
                }

                $medicine->fill([
                    'hsn_code' => $item->hsn_code ?: $medicine->hsn_code,
                    'pack_size' => $item->pack_size ?: $medicine->pack_size,
                    'manufacturer' => $item->manufacturer ?: $medicine->manufacturer,
                    'gst_percent' => $item->gst_percent ?: $medicine->gst_percent,
                    'mrp' => $item->mrp ?? $medicine->mrp,
                    'purchase_rate' => $item->purchase_rate ?: $medicine->purchase_rate,
                ])->save();

                $units = $item->stockUnits();
                $batchNumber = trim((string) ($item->batch_number ?: 'UNKNOWN'));

                $batch = $this->stockLedger->upsertBatch(
                    $medicine,
                    $batchNumber,
                    $item->expiry_date?->toDateString(),
                    $item->mrp !== null ? (float) $item->mrp : null,
                    (float) $item->purchase_rate,
                    $units,
                    $purchase->supplier_id,
                    $item->id
                );

                $this->stockLedger->increase(
                    $medicine,
                    $units,
                    MedicineStockTransaction::TYPE_PURCHASE,
                    $batch,
                    MedicinePurchaseItem::class,
                    $item->id,
                    'Purchase '.$purchase->invoice_number.
                        ($item->free_quantity > 0 ? " (incl. free {$item->free_quantity})" : ''),
                    $userId
                );
            }

            $purchase->forceFill([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'confirmed_by' => $userId,
                'outstanding_amount' => $purchase->grand_total,
                'payment_status' => 'unpaid',
                'paid_amount' => 0,
            ])->save();

            $this->supplierAccounts->postPurchase($purchase->fresh(), $userId);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'confirm',
                'module' => 'medicine_purchases',
                'description' => 'Confirmed purchase invoice '.$purchase->invoice_number,
                'meta' => ['purchase_id' => $purchase->id, 'grand_total' => $purchase->grand_total],
                'ip_address' => request()->ip(),
            ]);

            return $purchase->fresh(['items.medicine', 'supplier']);
        });
    }
}
