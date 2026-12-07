<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Enums\ShipmentStatus;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ShipmentService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $workers
     * @param  array<int, array<string, mixed>>  $expenses
     */
    public function create(array $data, array $items, array $workers, User $actor, array $expenses = [], bool $postInventory = true): Shipment
    {
        $shipment = DB::transaction(function () use ($data, $items, $workers, $actor, $expenses) {
            $payload = $this->prepareHeader($data);
            $payload['status'] = ShipmentStatus::Pending;
            $payload['created_by'] = $actor->id;
            $payload['inventory_posted_at'] = null;
            $payload['received_at'] = null;
            $payload['confirmed_by'] = null;

            $shipment = Shipment::query()->create($payload);
            $this->syncItems($shipment, $items);
            $this->syncWorkers($shipment, $workers);
            $this->syncExpenses($shipment, $expenses);
            $this->refreshTotals($shipment);

            $this->activityLogger->log(
                action: 'shipment.created',
                description: "Created shipment {$shipment->reference_number}",
                subject: $shipment,
                user: $actor,
                locationId: $shipment->location_id,
                properties: ['status' => $shipment->status->value],
            );

            return $shipment->fresh(['items.product', 'shipmentWorkers', 'expenses', 'location', 'driver', 'vehicle']);
        });

        if (! $postInventory) {
            return $shipment;
        }

        // Truck receiving is final on create: mark received and post stock immediately.
        return $this->confirmReceiving($shipment, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $workers
     * @param  array<int, array<string, mixed>>  $expenses
     */
    public function update(Shipment $shipment, array $data, array $items, array $workers, User $actor, array $expenses = []): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $items, $workers, $actor, $expenses) {
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Confirmed shipments cannot be edited.');
            }

            if ($shipment->status === ShipmentStatus::Cancelled) {
                throw new RuntimeException('Cancelled shipments cannot be edited.');
            }

            $payload = $this->prepareHeader($data);
            $shipment->update($payload);

            $this->syncItems($shipment, $items);
            $this->syncWorkers($shipment, $workers);
            $this->syncExpenses($shipment, $expenses);
            $this->refreshTotals($shipment);

            $this->activityLogger->log(
                action: 'shipment.updated',
                description: "Updated shipment {$shipment->reference_number}",
                subject: $shipment,
                user: $actor,
                locationId: $shipment->location_id,
            );

            return $shipment->fresh(['items.product', 'shipmentWorkers', 'expenses', 'location', 'driver', 'vehicle']);
        });
    }

    /**
     * @param  array<int, array{id:int, received_quantity:float|int|string}>|null  $itemOverrides
     */
    public function confirmReceiving(Shipment $shipment, User $actor, ?array $itemOverrides = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor, $itemOverrides) {
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->status === ShipmentStatus::Cancelled) {
                throw new RuntimeException('Cancelled shipments cannot be confirmed.');
            }

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Inventory for this shipment has already been posted.');
            }

            $shipment->load(['items.product', 'location']);

            if ($shipment->items->isEmpty()) {
                throw new InvalidArgumentException('Add at least one product before confirming receipt.');
            }

            if ($itemOverrides !== null) {
                $overridesById = collect($itemOverrides)->keyBy('id');

                foreach ($shipment->items as $item) {
                    if (! $overridesById->has($item->id)) {
                        continue;
                    }

                    $received = (float) $overridesById->get($item->id)['received_quantity'];
                    $item->update([
                        'received_quantity' => $received,
                        'quantity' => $received,
                        'line_total' => $received * (float) $item->unit_cost,
                    ]);
                }

                $shipment->load('items.product');
                $this->refreshTotals($shipment);
                $shipment->refresh()->load(['items.product', 'location']);
            }

            $lines = [];
            $hasShortage = false;

            foreach ($shipment->items as $item) {
                $received = (string) $item->received_quantity;

                if (bccomp($received, '0', 3) < 0) {
                    throw new InvalidArgumentException('Received quantity cannot be negative.');
                }

                if ($item->expected_quantity !== null
                    && bccomp($received, (string) $item->expected_quantity, 3) < 0) {
                    $hasShortage = true;
                }

                if (bccomp($received, '0', 3) === 0) {
                    $hasShortage = true;

                    continue;
                }

                $lines[] = [
                    'product_id' => $item->product_id,
                    'quantity' => $received,
                    'unit_price' => $item->unit_cost,
                ];
            }

            if ($lines !== []) {
                $this->inventoryService->applyInboundLines(
                    locationId: $shipment->location_id,
                    lines: $lines,
                    type: InventoryTransactionType::ShipmentIn,
                    source: $shipment,
                    actor: $actor,
                );
            }

            $status = $hasShortage || $lines === []
                ? ShipmentStatus::PartiallyReceived
                : ShipmentStatus::Received;

            // If every line has zero received, keep as partially received with posted marker
            // only when at least one positive quantity was posted. Zero-only confirmations
            // still mark posted to prevent duplicate attempts with empty stock impact.
            $shipment->update([
                'status' => $status,
                'received_at' => now(),
                'inventory_posted_at' => now(),
                'confirmed_by' => $actor->id,
            ]);

            $this->activityLogger->log(
                action: 'shipment.confirmed',
                description: "Confirmed receiving for {$shipment->reference_number}",
                subject: $shipment,
                user: $actor,
                locationId: $shipment->location_id,
                properties: [
                    'status' => $status->value,
                    'posted_lines' => count($lines),
                ],
            );

            return $shipment->fresh(['items.product', 'shipmentWorkers', 'location', 'driver', 'vehicle', 'confirmer']);
        });
    }

    public function cancel(Shipment $shipment, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor) {
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Cannot cancel a shipment after inventory has been posted.');
            }

            $shipment->update([
                'status' => ShipmentStatus::Cancelled,
            ]);

            $this->activityLogger->log(
                action: 'shipment.cancelled',
                description: "Cancelled shipment {$shipment->reference_number}",
                subject: $shipment,
                user: $actor,
                locationId: $shipment->location_id,
            );

            return $shipment->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareHeader(array $data): array
    {
        return [
            'location_id' => $data['location_id'],
            'driver_id' => null,
            'vehicle_id' => null,
            'shipment_date' => $data['shipment_date'],
            'arrival_time' => $data['arrival_time'] ?? null,
            'responsible_person' => $data['responsible_person'] ?? null,
            'notes' => $data['notes'] ?? null,
            'supplier_name' => $data['supplier_name'] ?? null,
            'driver_name' => filled($data['driver_name'] ?? null) ? trim((string) $data['driver_name']) : null,
            'driver_phone' => filled($data['driver_phone'] ?? null) ? trim((string) $data['driver_phone']) : null,
            'vehicle_registration' => filled($data['vehicle_registration'] ?? null) ? trim((string) $data['vehicle_registration']) : null,
            'vehicle_type' => filled($data['vehicle_type'] ?? null) ? trim((string) $data['vehicle_type']) : null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Shipment $shipment, array $items): void
    {
        if ($items === []) {
            throw new InvalidArgumentException('A shipment must include at least one product.');
        }

        $productIds = collect($items)->pluck('product_id');
        if ($productIds->count() !== $productIds->unique()->count()) {
            throw new InvalidArgumentException('Duplicate products are not allowed on a shipment.');
        }

        $shipment->items()->delete();

        foreach ($items as $item) {
            $product = Product::query()->with('unit')->findOrFail($item['product_id']);
            $received = (float) ($item['received_quantity'] ?? 0);
            $expected = $item['expected_quantity'] ?? null;
            $unitCost = (float) ($item['unit_cost'] ?? $product->default_cost ?? 0);

            $shipment->items()->create([
                'product_id' => $product->id,
                'expected_quantity' => $expected !== null && $expected !== '' ? $expected : null,
                'received_quantity' => $received,
                'quantity' => $received,
                'unit_name' => $product->unit?->abbreviation ?? $product->unit?->name,
                'unit_cost' => $unitCost,
                'line_total' => $received * $unitCost,
                'notes' => $item['notes'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $workers
     */
    private function syncWorkers(Shipment $shipment, array $workers): void
    {
        $shipment->shipmentWorkers()->delete();

        $count = 0;

        foreach ($workers as $workerRow) {
            $name = trim((string) ($workerRow['worker_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $shipment->shipmentWorkers()->create([
                'worker_id' => null,
                'worker_name' => $name,
                'role' => filled($workerRow['role'] ?? null) ? trim((string) $workerRow['role']) : null,
                'location_name' => null,
                'wage_amount' => null,
            ]);

            $count++;
        }

        $shipment->update([
            'workers_count' => $count,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $expenses
     */
    private function syncExpenses(Shipment $shipment, array $expenses): void
    {
        $shipment->expenses()->delete();

        foreach (array_values($expenses) as $index => $expenseRow) {
            $title = trim((string) ($expenseRow['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $shipment->expenses()->create([
                'title' => $title,
                'amount' => (float) ($expenseRow['amount'] ?? 0),
                'notes' => filled($expenseRow['notes'] ?? null) ? trim((string) $expenseRow['notes']) : null,
                'sort_order' => $index,
            ]);
        }
    }

    private function refreshTotals(Shipment $shipment): void
    {
        $shipment->load(['items', 'expenses']);

        $shipment->update([
            'total_quantity' => $shipment->items->sum(fn ($item) => (float) $item->received_quantity),
            'total_cost' => $shipment->items->sum(fn ($item) => (float) $item->line_total),
            'expenses_total' => $shipment->expenses->sum(fn ($expense) => (float) $expense->amount),
        ]);
    }
}
