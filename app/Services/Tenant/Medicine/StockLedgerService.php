<?php

namespace App\Services\Tenant\Medicine;

use App\Models\Tenant\Medicine;
use App\Models\Tenant\MedicineBatch;
use App\Models\Tenant\MedicineStockTransaction;
use Illuminate\Support\Facades\DB;

class StockLedgerService
{
    public function increase(
        Medicine $medicine,
        int $quantity,
        string $type,
        ?MedicineBatch $batch = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $userId = null
    ): MedicineStockTransaction {
        return $this->apply($medicine, abs($quantity), $type, $batch, $referenceType, $referenceId, $notes, $userId);
    }

    public function decrease(
        Medicine $medicine,
        int $quantity,
        string $type,
        ?MedicineBatch $batch = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $userId = null
    ): MedicineStockTransaction {
        return $this->apply($medicine, -abs($quantity), $type, $batch, $referenceType, $referenceId, $notes, $userId);
    }

    protected function apply(
        Medicine $medicine,
        int $signedQty,
        string $type,
        ?MedicineBatch $batch,
        ?string $referenceType,
        ?int $referenceId,
        ?string $notes,
        ?int $userId
    ): MedicineStockTransaction {
        return DB::connection('tenant')->transaction(function () use (
            $medicine, $signedQty, $type, $batch, $referenceType, $referenceId, $notes, $userId
        ) {
            $medicine = Medicine::query()->lockForUpdate()->findOrFail($medicine->id);
            $before = (int) $medicine->stock;
            $after = max(0, $before + $signedQty);

            $medicine->forceFill(['stock' => $after])->save();

            if ($batch) {
                $batch = MedicineBatch::query()->lockForUpdate()->findOrFail($batch->id);
                $batchQty = max(0, (int) $batch->quantity_available + $signedQty);
                $batch->forceFill([
                    'quantity_available' => $batchQty,
                    'status' => $batchQty <= 0
                        ? 'exhausted'
                        : ($batch->isExpired() ? 'expired' : 'active'),
                ])->save();
            }

            return MedicineStockTransaction::create([
                'medicine_id' => $medicine->id,
                'medicine_batch_id' => $batch?->id,
                'type' => $type,
                'quantity' => $signedQty,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $userId,
            ]);
        });
    }

    public function upsertBatch(
        Medicine $medicine,
        string $batchNumber,
        ?string $expiryDate,
        ?float $mrp,
        ?float $purchaseRate,
        int $addQty,
        ?int $supplierId = null,
        ?int $purchaseItemId = null
    ): MedicineBatch {
        $batch = MedicineBatch::query()->firstOrNew([
            'medicine_id' => $medicine->id,
            'batch_number' => $batchNumber,
        ]);

        if (! $batch->exists) {
            $batch->quantity_available = 0;
            $batch->quantity_purchased = 0;
        }

        $batch->fill([
            'supplier_id' => $supplierId ?: $batch->supplier_id,
            'medicine_purchase_item_id' => $purchaseItemId ?: $batch->medicine_purchase_item_id,
            'expiry_date' => $expiryDate ?: $batch->expiry_date,
            'mrp' => $mrp ?? $batch->mrp,
            'purchase_rate' => $purchaseRate ?? $batch->purchase_rate,
            'quantity_purchased' => (int) $batch->quantity_purchased + $addQty,
            'status' => 'active',
        ]);
        $batch->save();

        return $batch;
    }
}
