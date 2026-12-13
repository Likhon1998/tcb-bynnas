<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Enums\ShipmentStatus;
use App\Models\Driver;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Worker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ShipmentService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly InventoryLotService $inventoryLotService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $workers
     * @param  array<int, array<string, mixed>>  $expenses
     */
    public function create(array $data, array $items, array $workers, User $actor, array $expenses = [], bool $postInventory = false, array $chalanPhotos = []): Shipment
    {
        $shipment = DB::transaction(function () use ($data, $items, $workers, $actor, $expenses, $chalanPhotos) {
            $payload = $this->prepareHeader($data);
            $payload['status'] = ShipmentStatus::Pending;
            $payload['created_by'] = $actor->id;
            $payload['inventory_posted_at'] = null;
            $payload['received_at'] = null;
            $payload['confirmed_by'] = null;
            $payload['rejected_by'] = null;
            $payload['rejected_at'] = null;
            $payload['rejection_reason'] = null;

            $shipment = Shipment::query()->create($payload);
            $this->syncItems($shipment, $items);
            $this->syncWorkers($shipment, $workers);
            $this->syncExpenses($shipment, $expenses);
            $this->storeChalanPhotos($shipment, $chalanPhotos, $actor);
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

        return $this->confirmReceiving($shipment, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $workers
     * @param  array<int, array<string, mixed>>  $expenses
     */
    public function update(Shipment $shipment, array $data, array $items, array $workers, User $actor, array $expenses = [], array $chalanPhotos = []): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $items, $workers, $actor, $expenses, $chalanPhotos) {
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Confirmed shipments cannot be edited.');
            }

            if (! $shipment->status->isEditable()) {
                throw new RuntimeException('Only shipments waiting for approval can be edited.');
            }

            $payload = $this->prepareHeader($data);
            $shipment->update($payload);

            $this->syncItems($shipment, $items);
            $this->syncWorkers($shipment, $workers);
            $this->syncExpenses($shipment, $expenses);
            $this->storeChalanPhotos($shipment, $chalanPhotos, $actor);
            $this->refreshTotals($shipment);

            if ($shipment->status === ShipmentStatus::Rejected) {
                $shipment->update([
                    'status' => ShipmentStatus::Pending,
                    'rejection_reason' => null,
                    'rejected_by' => null,
                    'rejected_at' => null,
                ]);
            }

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

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Inventory for this shipment has already been posted.');
            }

            if ($shipment->status === ShipmentStatus::Cancelled) {
                throw new RuntimeException('Cancelled shipments cannot be confirmed.');
            }

            if ($shipment->status !== ShipmentStatus::Pending) {
                throw new RuntimeException('Only chalans waiting for approval can be approved.');
            }

            if (! $actor->canApproveChalan()) {
                throw new RuntimeException('Only an admin can approve a chalan.');
            }

            $shipment->load(['items.product', 'location', 'photos']);

            if ($shipment->photos->isEmpty()) {
                throw new RuntimeException('Add the chalan photo before approving this shipment.');
            }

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

                if ($item->expires_on) {
                    $this->inventoryLotService->recordInbound(
                        locationId: (int) $shipment->location_id,
                        productId: (int) $item->product_id,
                        quantity: $received,
                        expiresOn: $item->expires_on->toDateString(),
                        actor: $actor,
                        source: $shipment,
                    );
                } elseif ($item->product?->tracks_expiry) {
                    throw new InvalidArgumentException(
                        __('Expiry date is required for products that track expiry.')
                    );
                }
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
                'rejection_reason' => null,
                'rejected_by' => null,
                'rejected_at' => null,
            ]);

            $this->activityLogger->log(
                action: 'shipment.confirmed',
                description: "Approved chalan {$shipment->reference_number} and posted inventory",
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

    public function reject(Shipment $shipment, User $actor, string $reason): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor, $reason) {
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if (! $actor->canApproveChalan()) {
                throw new RuntimeException('Only an admin can send a chalan back.');
            }

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Cannot send back a shipment after inventory has been posted.');
            }

            if ($shipment->status !== ShipmentStatus::Pending) {
                throw new RuntimeException('Only chalans waiting for approval can be sent back.');
            }

            $shipment->update([
                'status' => ShipmentStatus::Rejected,
                'rejection_reason' => trim($reason),
                'rejected_by' => $actor->id,
                'rejected_at' => now(),
            ]);

            $this->activityLogger->log(
                action: 'shipment.rejected',
                description: "Sent chalan {$shipment->reference_number} back for correction",
                subject: $shipment,
                user: $actor,
                locationId: $shipment->location_id,
                properties: ['reason' => trim($reason)],
            );

            return $shipment->fresh(['items.product', 'location', 'rejector']);
        });
    }

    public function cancel(Shipment $shipment, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor) {
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->inventoryHasBeenPosted()) {
                throw new RuntimeException('Cannot cancel a shipment after inventory has been posted.');
            }

            if (! $shipment->status->isEditable()) {
                throw new RuntimeException('Only shipments waiting for approval can be cancelled.');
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
     * @param  list<UploadedFile|null>  $photos
     */
    public function addChalanPhotos(Shipment $shipment, array $photos, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $photos, $actor) {
            $this->storeChalanPhotos($shipment, $photos, $actor);

            $this->activityLogger->log(
                action: 'shipment.photos_added',
                description: "Added chalan photos to shipment {$shipment->reference_number}",
                subject: $shipment,
                user: $actor,
                locationId: $shipment->location_id,
            );

            return $shipment->fresh(['photos']);
        });
    }

    /**
     * @param  list<UploadedFile|null>  $photos
     */
    private function storeChalanPhotos(Shipment $shipment, array $photos, User $actor): void
    {
        foreach ($photos as $photo) {
            if (! $photo instanceof UploadedFile || ! $photo->isValid()) {
                continue;
            }

            $shipment->photos()->create([
                'image_path' => $photo->store('shipments/chalan', 'public'),
                'original_name' => $photo->getClientOriginalName(),
                'uploaded_by' => $actor->id,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareHeader(array $data): array
    {
        $driverName = filled($data['driver_name'] ?? null) ? trim((string) $data['driver_name']) : null;
        $driverPhone = filled($data['driver_phone'] ?? null) ? trim((string) $data['driver_phone']) : null;
        $vehicleRegistration = filled($data['vehicle_registration'] ?? null) ? trim((string) $data['vehicle_registration']) : null;

        return [
            'location_id' => $data['location_id'],
            'driver_id' => $this->matchingDriverId($driverName, $driverPhone),
            'vehicle_id' => $this->matchingVehicleId($vehicleRegistration),
            'shipment_date' => $data['shipment_date'],
            'arrival_time' => $data['arrival_time'] ?? null,
            'responsible_person' => $data['responsible_person'] ?? null,
            'notes' => $data['notes'] ?? null,
            'supplier_name' => $data['supplier_name'] ?? null,
            'driver_name' => $driverName,
            'driver_phone' => $driverPhone,
            'vehicle_registration' => $vehicleRegistration,
            'vehicle_type' => filled($data['vehicle_type'] ?? null) ? trim((string) $data['vehicle_type']) : null,
        ];
    }

    private function matchingDriverId(?string $name, ?string $phone): ?int
    {
        if (! $name) {
            return null;
        }

        $matches = Driver::query()
            ->whereRaw('lower(trim(name)) = ?', [mb_strtolower($name)])
            ->get();

        if ($phone) {
            $byPhone = $matches->first(fn (Driver $driver) => trim((string) $driver->phone) === $phone);
            if ($byPhone) {
                return $byPhone->id;
            }
        }

        return $matches->count() === 1 ? $matches->first()->id : null;
    }

    private function matchingVehicleId(?string $registration): ?int
    {
        if (! $registration) {
            return null;
        }

        $plate = mb_strtolower(preg_replace('/\s+/', '', $registration) ?? '');

        $match = Vehicle::query()
            ->whereRaw("replace(lower(trim(plate_number)), ' ', '') = ?", [$plate])
            ->first();

        return $match?->id;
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
                'expires_on' => filled($item['expires_on'] ?? null) ? $item['expires_on'] : null,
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

            $matches = Worker::query()
                ->where('location_id', $shipment->location_id)
                ->whereRaw('lower(trim(name)) = ?', [mb_strtolower($name)])
                ->get();

            $shipment->shipmentWorkers()->create([
                'worker_id' => $matches->count() === 1 ? $matches->first()->id : null,
                'worker_name' => $name,
                'role' => filled($workerRow['role'] ?? null) ? trim((string) $workerRow['role']) : null,
                'location_name' => $shipment->location?->name,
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
