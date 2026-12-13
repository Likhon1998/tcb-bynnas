<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Models\InventoryTransaction;
use App\Models\LocationInventory;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class InventoryService
{
    /**
     * Apply a signed stock movement inside a database transaction.
     * Positive quantity increases stock; negative quantity decreases stock.
     */
    public function adjustStock(
        int $locationId,
        int $productId,
        string|float $quantityChange,
        InventoryTransactionType $type,
        ?Model $source = null,
        ?string $unitPrice = null,
        ?User $actor = null,
        ?string $notes = null,
        bool $allowNegative = false,
        ?CarbonInterface $occurredAt = null,
    ): InventoryTransaction {
        return DB::transaction(function () use (
            $locationId,
            $productId,
            $quantityChange,
            $type,
            $source,
            $unitPrice,
            $actor,
            $notes,
            $allowNegative,
            $occurredAt,
        ) {
            $change = $this->normalizeDecimal($quantityChange);

            if (bccomp($change, '0', 3) === 0) {
                throw new InvalidArgumentException('Quantity change cannot be zero.');
            }

            $inventory = LocationInventory::query()
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                $inventory = LocationInventory::query()->create([
                    'location_id' => $locationId,
                    'product_id' => $productId,
                    'quantity_on_hand' => 0,
                    'quantity_reserved' => 0,
                ]);

                $inventory = LocationInventory::query()
                    ->whereKey($inventory->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $before = $this->normalizeDecimal($inventory->quantity_on_hand);
            $after = bcadd($before, $change, 3);

            if (! $allowNegative && bccomp($after, '0', 3) < 0) {
                throw new RuntimeException(__('Insufficient stock for this operation.'));
            }

            $inventory->update([
                'quantity_on_hand' => $after,
                'last_moved_at' => $occurredAt?->toDateTimeString() ?? now(),
            ]);

            return InventoryTransaction::query()->create([
                'location_id' => $locationId,
                'product_id' => $productId,
                'type' => $type,
                'quantity' => $change,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_price' => $unitPrice,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'created_by' => $actor?->id,
                'notes' => $notes,
                'occurred_at' => $occurredAt ?? now(),
            ]);
        });
    }

    /**
     * @param  array<int, array{product_id:int, quantity:string|float|int, unit_price?:string|float|null, notes?:string|null}>  $lines
     * @return array<int, InventoryTransaction>
     */
    public function applyInboundLines(
        int $locationId,
        array $lines,
        InventoryTransactionType $type,
        Model $source,
        ?User $actor = null,
        bool $allowNegative = false,
        ?CarbonInterface $occurredAt = null,
    ): array {
        if (! $type->isInbound()) {
            throw new InvalidArgumentException('Inbound posting requires an inbound transaction type.');
        }

        return DB::transaction(function () use ($locationId, $lines, $type, $source, $actor, $allowNegative, $occurredAt) {
            $transactions = [];

            foreach ($lines as $line) {
                $quantity = $this->normalizeDecimal($line['quantity']);

                if (bccomp($quantity, '0', 3) <= 0) {
                    throw new InvalidArgumentException('Inbound quantity must be greater than zero.');
                }

                $transactions[] = $this->adjustStock(
                    locationId: $locationId,
                    productId: (int) $line['product_id'],
                    quantityChange: $quantity,
                    type: $type,
                    source: $source,
                    unitPrice: isset($line['unit_price']) ? $this->normalizeDecimal($line['unit_price'], 2) : null,
                    actor: $actor,
                    notes: $line['notes'] ?? null,
                    allowNegative: $allowNegative,
                    occurredAt: $occurredAt,
                );
            }

            return $transactions;
        });
    }

    /**
     * @param  array<int, array{product_id:int, quantity:string|float|int, unit_price?:string|float|null, notes?:string|null}>  $lines
     * @return array<int, InventoryTransaction>
     */
    public function applyOutboundLines(
        int $locationId,
        array $lines,
        InventoryTransactionType $type,
        Model $source,
        ?User $actor = null,
        bool $allowNegative = false,
        ?CarbonInterface $occurredAt = null,
    ): array {
        if ($type->isInbound()) {
            throw new InvalidArgumentException('Outbound posting requires an outbound transaction type.');
        }

        return DB::transaction(function () use ($locationId, $lines, $type, $source, $actor, $allowNegative, $occurredAt) {
            $transactions = [];

            foreach ($lines as $line) {
                $quantity = $this->normalizeDecimal($line['quantity']);

                if (bccomp($quantity, '0', 3) <= 0) {
                    throw new InvalidArgumentException('Outbound quantity must be greater than zero.');
                }

                $transactions[] = $this->adjustStock(
                    locationId: $locationId,
                    productId: (int) $line['product_id'],
                    quantityChange: bcmul($quantity, '-1', 3),
                    type: $type,
                    source: $source,
                    unitPrice: isset($line['unit_price']) ? $this->normalizeDecimal($line['unit_price'], 2) : null,
                    actor: $actor,
                    notes: $line['notes'] ?? null,
                    allowNegative: $allowNegative,
                    occurredAt: $occurredAt,
                );
            }

            return $transactions;
        });
    }

    /**
     * @param  array<int, array{product_id:int, quantity:string|float|int}>  $lines
     * @return array{out: array<int, InventoryTransaction>, in: array<int, InventoryTransaction>}
     */
    public function transferStock(
        int $fromLocationId,
        int $toLocationId,
        array $lines,
        Model $source,
        ?User $actor = null,
        bool $allowNegative = false,
        ?CarbonInterface $occurredAt = null,
    ): array {
        if ($fromLocationId === $toLocationId) {
            throw new InvalidArgumentException('Source and destination locations must differ.');
        }

        return DB::transaction(function () use ($fromLocationId, $toLocationId, $lines, $source, $actor, $allowNegative, $occurredAt) {
            $outbound = $this->applyOutboundLines(
                $fromLocationId,
                $lines,
                InventoryTransactionType::TransferOut,
                $source,
                $actor,
                $allowNegative,
                $occurredAt,
            );

            $inbound = $this->applyInboundLines(
                $toLocationId,
                $lines,
                InventoryTransactionType::TransferIn,
                $source,
                $actor,
                $allowNegative,
                $occurredAt,
            );

            return [
                'out' => $outbound,
                'in' => $inbound,
            ];
        });
    }

    public function quantityOnHand(int $locationId, int $productId): string
    {
        $qty = LocationInventory::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->value('quantity_on_hand');

        return $this->normalizeDecimal($qty ?? 0);
    }

    public function normalizeDecimal(string|float|int $value, int $scale = 3): string
    {
        return number_format((float) $value, $scale, '.', '');
    }
}
