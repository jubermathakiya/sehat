<?php

namespace App\Services\Tenant\Medicine;

use App\Models\Tenant\MedicinePurchase;
use App\Models\Tenant\MedicinePurchaseReturn;
use App\Models\Tenant\MedicineSupplier;
use App\Models\Tenant\MedicineSupplierLedger;
use App\Models\Tenant\MedicineSupplierPayment;
use App\Support\Amount;
use Illuminate\Support\Facades\DB;

class SupplierAccountService
{
    public function findOrCreateFromBill(array $supplierData, bool $createIfMissing = true): ?MedicineSupplier
    {
        $gst = trim((string) ($supplierData['gst_number'] ?? ''));
        $name = trim((string) ($supplierData['name'] ?? ''));
        $mobile = trim((string) ($supplierData['mobile'] ?? ''));

        $query = MedicineSupplier::query();
        if ($gst !== '') {
            $existing = (clone $query)->where('gst_number', $gst)->first();
            if ($existing) {
                return $this->fillMissing($existing, $supplierData);
            }
        }

        if ($name !== '') {
            $existing = (clone $query)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
            if ($existing) {
                return $this->fillMissing($existing, $supplierData);
            }
        }

        if ($mobile !== '') {
            $existing = (clone $query)->where('mobile', $mobile)->first();
            if ($existing) {
                return $this->fillMissing($existing, $supplierData);
            }
        }

        if (! $createIfMissing || $name === '') {
            return null;
        }

        return MedicineSupplier::create([
            'name' => $name,
            'contact_person' => $supplierData['contact_person'] ?? null,
            'mobile' => $supplierData['mobile'] ?? null,
            'email' => $supplierData['email'] ?? null,
            'address' => $supplierData['address'] ?? null,
            'gst_number' => $supplierData['gst_number'] ?? null,
            'drug_license_number' => $supplierData['drug_license_number'] ?? null,
            'status' => 'active',
        ]);
    }

    protected function fillMissing(MedicineSupplier $supplier, array $data): MedicineSupplier
    {
        $updates = [];
        foreach (['contact_person', 'mobile', 'email', 'address', 'gst_number', 'drug_license_number'] as $field) {
            if (blank($supplier->{$field}) && filled($data[$field] ?? null)) {
                $updates[$field] = $data[$field];
            }
        }
        if ($updates) {
            $supplier->update($updates);
        }

        return $supplier;
    }

    public function postPurchase(MedicinePurchase $purchase, ?int $userId = null): void
    {
        $supplier = $purchase->supplier;
        if (! $supplier) {
            return;
        }

        DB::connection('tenant')->transaction(function () use ($purchase, $supplier, $userId) {
            $supplier = MedicineSupplier::query()->lockForUpdate()->findOrFail($supplier->id);
            $amount = Amount::cast($purchase->grand_total);
            $balance = Amount::cast($supplier->outstanding_balance) + $amount;

            $supplier->forceFill([
                'total_purchases' => Amount::cast($supplier->total_purchases) + $amount,
                'outstanding_balance' => $balance,
            ])->save();

            MedicineSupplierLedger::create([
                'supplier_id' => $supplier->id,
                'entry_date' => $purchase->invoice_date?->toDateString() ?? now()->toDateString(),
                'entry_type' => MedicineSupplierLedger::TYPE_PURCHASE,
                'debit' => $amount,
                'credit' => 0,
                'balance_after' => $balance,
                'reference_type' => MedicinePurchase::class,
                'reference_id' => $purchase->id,
                'description' => 'Purchase invoice '.$purchase->invoice_number,
                'created_by' => $userId,
            ]);
        });
    }

    public function recordPayment(array $data, ?int $userId = null): MedicineSupplierPayment
    {
        return DB::connection('tenant')->transaction(function () use ($data, $userId) {
            $supplier = MedicineSupplier::query()->lockForUpdate()->findOrFail($data['supplier_id']);
            $amount = Amount::cast($data['amount'] ?? 0);

            $payment = MedicineSupplierPayment::create([
                'supplier_id' => $supplier->id,
                'medicine_purchase_id' => $data['medicine_purchase_id'] ?? null,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'payment_mode' => $data['payment_mode'],
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $balance = max(0, Amount::cast($supplier->outstanding_balance) - $amount);
            $supplier->forceFill([
                'total_payments' => Amount::cast($supplier->total_payments) + $amount,
                'outstanding_balance' => $balance,
            ])->save();

            if (! empty($data['medicine_purchase_id'])) {
                $purchase = MedicinePurchase::query()->lockForUpdate()->findOrFail($data['medicine_purchase_id']);
                $purchase->forceFill([
                    'paid_amount' => Amount::cast($purchase->paid_amount) + $amount,
                ])->save();
                $purchase->refreshPaymentStatus();
            }

            MedicineSupplierLedger::create([
                'supplier_id' => $supplier->id,
                'entry_date' => $data['payment_date'],
                'entry_type' => MedicineSupplierLedger::TYPE_PAYMENT,
                'debit' => 0,
                'credit' => $amount,
                'balance_after' => $balance,
                'reference_type' => MedicineSupplierPayment::class,
                'reference_id' => $payment->id,
                'description' => 'Payment '.strtoupper(str_replace('_', ' ', $data['payment_mode'])),
                'created_by' => $userId,
            ]);

            return $payment;
        });
    }

    public function postReturn(MedicinePurchaseReturn $return, ?int $userId = null): void
    {
        $supplier = $return->supplier;
        if (! $supplier) {
            return;
        }

        DB::connection('tenant')->transaction(function () use ($return, $supplier, $userId) {
            $supplier = MedicineSupplier::query()->lockForUpdate()->findOrFail($supplier->id);
            $amount = Amount::cast($return->total_amount);
            $balance = max(0, Amount::cast($supplier->outstanding_balance) - $amount);

            $supplier->forceFill([
                'total_purchases' => max(0, Amount::cast($supplier->total_purchases) - $amount),
                'outstanding_balance' => $balance,
            ])->save();

            MedicineSupplierLedger::create([
                'supplier_id' => $supplier->id,
                'entry_date' => $return->return_date->toDateString(),
                'entry_type' => MedicineSupplierLedger::TYPE_RETURN,
                'debit' => 0,
                'credit' => $amount,
                'balance_after' => $balance,
                'reference_type' => MedicinePurchaseReturn::class,
                'reference_id' => $return->id,
                'description' => 'Purchase return '.$return->return_number,
                'created_by' => $userId,
            ]);
        });
    }

    public function setOpeningBalance(MedicineSupplier $supplier, int|float $amount, ?int $userId = null): void
    {
        DB::connection('tenant')->transaction(function () use ($supplier, $amount, $userId) {
            $supplier = MedicineSupplier::query()->lockForUpdate()->findOrFail($supplier->id);
            $amount = Amount::cast($amount);
            $diff = $amount - Amount::cast($supplier->opening_balance);
            $newOutstanding = Amount::cast($supplier->outstanding_balance) + $diff;

            $supplier->forceFill([
                'opening_balance' => $amount,
                'outstanding_balance' => $newOutstanding,
            ])->save();

            MedicineSupplierLedger::create([
                'supplier_id' => $supplier->id,
                'entry_date' => now()->toDateString(),
                'entry_type' => MedicineSupplierLedger::TYPE_OPENING,
                'debit' => $diff > 0 ? $diff : 0,
                'credit' => $diff < 0 ? abs($diff) : 0,
                'balance_after' => $newOutstanding,
                'reference_type' => MedicineSupplier::class,
                'reference_id' => $supplier->id,
                'description' => 'Opening balance adjustment',
                'created_by' => $userId,
            ]);
        });
    }
}
