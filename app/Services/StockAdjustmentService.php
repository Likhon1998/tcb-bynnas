<?php

namespace App\Services;

use App\Enums\AdjustmentType;
use App\Enums\InventoryTransactionType;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockAdjustmentService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly InventoryLotService $inventoryLotService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array<int, array{product_id:int, quantity:string|float|int, notes?:string|null, expires_on?:string|null}>  $lines
     */
    public function recordOpeningStock(
        int $locationId,
        array $lines,
        User $actor,
        ?string $notes = null,
        ?string $adjustmentDate = null,
        bool $allowNegative = false,
    ): StockAdjustment {
        $normalized = collect($lines)->map(fn (array $line) => [
            'product_id' => (int) $line['product_id'],
            'signed' => abs((float) $line['quantity']),
            'notes' => $line['notes'] ?? null,
            'expires_on' => filled($line['expires_on'] ?? null) ? $line['expires_on'] : null,
            'type' => InventoryTransactionType::OpeningBalance,
        ])->all();

        return $this->post(
            locationId: $locationId,
            lines: $normalized,
            actor: $actor,
            mode: 'opening',
            reason: 'Opening Stock',
            notes: $notes,
            adjustmentDate: $adjustmentDate,
            allowNegative: $allowNegative,
        );
    }

    /**
     * @param  array<int, array{product_id:int, quantity_change:string|float|int, reason?:string|null}>  $lines
     */
    public function recordAdjustment(
        int $locationId,
        array $lines,
        User $actor,
        ?string $reason = null,
        ?string $notes = null,
        ?string $adjustmentDate = null,
        bool $allowNegative = false,
    ): StockAdjustment {
        $normalized = collect($lines)->map(function (array $line) {
            $signed = (float) $line['quantity_change'];

            return [
                'product_id' => (int) $line['product_id'],
                'signed' => $signed,
                'notes' => $line['reason'] ?? null,
                'type' => $signed > 0
                    ? InventoryTransactionType::AdjustmentIn
                    : InventoryTransactionType::AdjustmentOut,
            ];
        })->all();

        return $this->post(
            locationId: $locationId,
            lines: $normalized,
            actor: $actor,
            mode: 'adjustment',
            reason: $reason ?: 'Stock Adjustment',
            notes: $notes,
            adjustmentDate: $adjustmentDate,
            allowNegative: $allowNegative,
        );
    }

    /**
     * @param  array<int, array{product_id:int, quantity:string|float|int, notes?:string|null}>  $lines
     */
    public function recordDamage(
        int $locationId,
        array $lines,
        User $actor,
        ?string $notes = null,
        ?string $adjustmentDate = null,
        bool $allowNegative = false,
    ): StockAdjustment {
        $normalized = collect($lines)->map(fn (array $line) => [
            'product_id' => (int) $line['product_id'],
            'signed' => -abs((float) $line['quantity']),
            'notes' => $line['notes'] ?? null,
            'type' => InventoryTransactionType::DamageOut,
        ])->all();

        return $this->post(
            locationId: $locationId,
            lines: $normalized,
            actor: $actor,
            mode: 'damage',
            reason: 'Damaged / Lost',
            notes: $notes,
            adjustmentDate: $adjustmentDate,
            allowNegative: $allowNegative,
        );
    }

    /**
     * @param  array<int, array{product_id:int, signed:float, notes?:string|null, type:InventoryTransactionType, expires_on?:string|null}>  $lines
     */
    private function post(
        int $locationId,
        array $lines,
        User $actor,
        string $mode,
        string $reason,
        ?string $notes = null,
        ?string $adjustmentDate = null,
        bool $allowNegative = false,
    ): StockAdjustment {
        if ($lines === []) {
            throw new InvalidArgumentException('Add at least one product line.');
        }

        return DB::transaction(function () use ($locationId, $lines, $actor, $mode, $reason, $notes, $adjustmentDate, $allowNegative) {
            $hasIncrease = false;
            $hasDecrease = false;

            foreach ($lines as $line) {
                if (bccomp((string) $line['signed'], '0', 3) === 0) {
                    throw new InvalidArgumentException('Quantity change cannot be zero.');
                }

                $hasIncrease = $hasIncrease || $line['signed'] > 0;
                $hasDecrease = $hasDecrease || $line['signed'] < 0;
            }

            $adjustmentType = match (true) {
                $hasIncrease && $hasDecrease => AdjustmentType::Mixed,
                $hasIncrease => AdjustmentType::Increase,
                default => AdjustmentType::Decrease,
            };

            $adjustment = StockAdjustment::query()->create([
                'location_id' => $locationId,
                'adjustment_date' => $adjustmentDate ?: now()->toDateString(),
                'type' => $adjustmentType,
                'reason' => $reason,
                'created_by' => $actor->id,
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                $before = $this->inventoryService->quantityOnHand($locationId, (int) $line['product_id']);

                $transaction = $this->inventoryService->adjustStock(
                    locationId: $locationId,
                    productId: (int) $line['product_id'],
                    quantityChange: $line['signed'],
                    type: $line['type'],
                    source: $adjustment,
                    actor: $actor,
                    notes: $line['notes'] ?? $reason,
                    allowNegative: $allowNegative,
                );

                $adjustment->items()->create([
                    'product_id' => (int) $line['product_id'],
                    'quantity_before' => $before,
                    'quantity_change' => $line['signed'],
                    'quantity_after' => $transaction->quantity_after,
                    'reason' => $line['notes'] ?? $reason,
                ]);

                if ($mode === 'opening' && $line['signed'] > 0 && filled($line['expires_on'] ?? null)) {
                    $this->inventoryLotService->recordInbound(
                        locationId: $locationId,
                        productId: (int) $line['product_id'],
                        quantity: $line['signed'],
                        expiresOn: (string) $line['expires_on'],
                        actor: $actor,
                        source: $adjustment,
                    );
                }
            }

            $this->activityLogger->log(
                action: $mode === 'opening' ? 'inventory.updated' : 'stock.adjusted',
                description: "Recorded {$mode} stock for {$adjustment->reference_number}",
                subject: $adjustment,
                user: $actor,
                locationId: $locationId,
                module: 'Inventory',
                reference: $adjustment->reference_number,
            );

            return $adjustment->fresh(['items.product', 'location', 'inventoryTransactions']);
        });
    }
}
