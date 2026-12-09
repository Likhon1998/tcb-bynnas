<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Enums\WastageReason;
use App\Models\User;
use App\Models\Wastage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WastageService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array<int, array{product_id:int, quantity:string|float|int, notes?:string|null}>  $lines
     */
    public function record(
        int $locationId,
        array $lines,
        User $actor,
        WastageReason|string $reason = WastageReason::Other,
        ?string $notes = null,
        ?string $wastageDate = null,
        bool $allowNegative = false,
    ): Wastage {
        if ($lines === []) {
            throw new InvalidArgumentException(__('Add at least one product line.'));
        }

        $reasonEnum = $reason instanceof WastageReason
            ? $reason
            : WastageReason::from($reason);

        return DB::transaction(function () use ($locationId, $lines, $actor, $reasonEnum, $notes, $wastageDate, $allowNegative) {
            $wastage = Wastage::query()->create([
                'location_id' => $locationId,
                'wastage_date' => $wastageDate ?: now()->toDateString(),
                'reason' => $reasonEnum,
                'created_by' => $actor->id,
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                $productId = (int) $line['product_id'];
                $quantity = abs((float) $line['quantity']);

                if (bccomp((string) $quantity, '0', 3) !== 1) {
                    throw new InvalidArgumentException(__('Wastage quantity must be greater than zero.'));
                }

                $before = $this->inventoryService->quantityOnHand($locationId, $productId);

                $transaction = $this->inventoryService->adjustStock(
                    locationId: $locationId,
                    productId: $productId,
                    quantityChange: -$quantity,
                    type: InventoryTransactionType::WastageOut,
                    source: $wastage,
                    actor: $actor,
                    notes: $line['notes'] ?? $reasonEnum->label(),
                    allowNegative: $allowNegative,
                    occurredAt: $wastage->wastage_date?->startOfDay(),
                );

                $wastage->items()->create([
                    'product_id' => $productId,
                    'quantity_before' => $before,
                    'quantity' => $quantity,
                    'quantity_after' => $transaction->quantity_after,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            $this->activityLogger->log(
                action: 'wastage.recorded',
                description: "Recorded wastage {$wastage->reference_number}",
                subject: $wastage,
                user: $actor,
                locationId: $locationId,
                module: 'Inventory',
                reference: $wastage->reference_number,
            );

            return $wastage->fresh(['items.product', 'location', 'creator', 'inventoryTransactions']);
        });
    }
}
