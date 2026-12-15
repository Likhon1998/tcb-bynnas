<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SaleService
{
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly InventoryService $inventoryService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<int, array{product_id:int, quantity:float|int|string, unit_price?:float|int|string|null}>  $items
     */
    public function create(array $header, array $items, User $actor, bool $confirm = false): Sale
    {
        return DB::transaction(function () use ($header, $items, $actor, $confirm) {
            $sale = $this->persistNew($header, $items, $actor);

            if ($this->mustAwaitApproval($actor)) {
                $sale->update([
                    'status' => SaleStatus::Pending,
                    'rejection_reason' => null,
                    'rejected_by' => null,
                    'rejected_at' => null,
                ]);

                $this->activityLogger->log(
                    action: 'sale.pending',
                    description: "Submitted {$sale->reference_number} for approval",
                    subject: $sale,
                    user: $actor,
                    locationId: $sale->location_id,
                );

                return $sale->fresh(['items.product.unit', 'location']);
            }

            if ($confirm) {
                return $this->confirm($sale, $actor);
            }

            return $sale->fresh(['items.product.unit', 'location']);
        });
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<int, array{product_id:int, quantity:float|int|string, unit_price?:float|int|string|null}>  $items
     */
    public function update(Sale $sale, array $header, array $items, User $actor): Sale
    {
        return DB::transaction(function () use ($sale, $header, $items, $actor) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === SaleStatus::Cancelled) {
                throw new RuntimeException('Cancelled transactions cannot be edited.');
            }

            $wasPosted = $sale->inventoryHasBeenPosted() && $sale->status === SaleStatus::Completed;
            $awaitApproval = $this->mustAwaitApproval($actor);

            if ($wasPosted) {
                $this->reverseInventory($sale, $actor, 'Edit reversal');
            }

            $prepared = $this->prepareItems((int) ($header['location_id'] ?? $sale->location_id), $items, $header);
            $type = $this->resolveType($header['transaction_type'] ?? $sale->transaction_type);

            $workerIds = $this->normalizeWorkerIds($header['worker_ids'] ?? [], (int) ($header['location_id'] ?? $sale->location_id));

            $nextStatus = $awaitApproval
                ? SaleStatus::Pending
                : SaleStatus::Draft;

            $sale->update([
                'location_id' => $header['location_id'] ?? $sale->location_id,
                'sale_date' => $header['sale_date'] ?? $sale->sale_date,
                'transaction_type' => $type,
                'customer_name' => $header['customer_name'] ?? null,
                'customer_phone' => $header['customer_phone'] ?? null,
                'responsible_employee' => $this->workerNames($workerIds) ?: ($header['responsible_employee'] ?? null),
                'subtotal' => $prepared['subtotal'],
                'discount_amount' => $prepared['discount'],
                'total_amount' => $prepared['total'],
                'notes' => $header['notes'] ?? null,
                'inventory_posted_at' => null,
                'confirmed_by' => null,
                'rejection_reason' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'status' => $nextStatus,
            ]);

            $sale->items()->delete();
            foreach ($prepared['lines'] as $line) {
                $sale->items()->create($line);
            }

            $sale->workers()->sync($workerIds);

            $this->activityLogger->log(
                action: 'sale.updated',
                description: "Updated {$sale->reference_number}",
                subject: $sale,
                user: $actor,
                locationId: $sale->location_id,
            );

            if (! $awaitApproval && ($wasPosted || ! empty($header['confirm']))) {
                return $this->confirm($sale->fresh(), $actor);
            }

            return $sale->fresh(['items.product.unit', 'location']);
        });
    }

    public function confirm(Sale $sale, User $actor): Sale
    {
        return DB::transaction(function () use ($sale, $actor) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === SaleStatus::Cancelled) {
                throw new RuntimeException('Cancelled transactions cannot be confirmed.');
            }

            if ($sale->status === SaleStatus::Rejected) {
                throw new RuntimeException('Rejected sales must be edited and resubmitted first.');
            }

            if ($sale->inventoryHasBeenPosted() && $sale->status === SaleStatus::Completed) {
                throw new RuntimeException('This transaction has already been posted to inventory.');
            }

            if (
                Setting::salesRequireApproval()
                && $sale->status === SaleStatus::Pending
                && ! $actor->canApproveChalan()
            ) {
                throw new RuntimeException('Only admin can approve pending sales.');
            }

            $sale->load(['items.product', 'location']);

            if ($sale->items->isEmpty()) {
                throw new InvalidArgumentException('Add at least one product.');
            }

            $this->inventoryService->applyOutboundLines(
                locationId: $sale->location_id,
                lines: $sale->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'notes' => $sale->isDistribution() ? 'Distribution' : 'Sale',
                ])->all(),
                type: $sale->transaction_type->inventoryOutboundType(),
                source: $sale,
                actor: $actor,
            );

            $sale->update([
                'status' => SaleStatus::Completed,
                'inventory_posted_at' => now(),
                'confirmed_by' => $actor->id,
                'cancelled_at' => null,
                'cancelled_by' => null,
                'rejection_reason' => null,
                'rejected_by' => null,
                'rejected_at' => null,
            ]);

            $this->activityLogger->log(
                action: 'sale.confirmed',
                description: "Confirmed {$sale->reference_number}",
                subject: $sale,
                user: $actor,
                locationId: $sale->location_id,
                properties: [
                    'transaction_type' => $sale->transaction_type->value,
                    'total_amount' => $sale->total_amount,
                ],
            );

            return $sale->fresh(['items.product.unit', 'location', 'confirmer']);
        });
    }

    public function reject(Sale $sale, User $actor, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $actor, $reason) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if (! $actor->canApproveChalan()) {
                throw new RuntimeException('Only admin can reject sales.');
            }

            if ($sale->status !== SaleStatus::Pending || $sale->inventoryHasBeenPosted()) {
                throw new RuntimeException('Only pending sales waiting for approval can be rejected.');
            }

            $sale->update([
                'status' => SaleStatus::Rejected,
                'rejection_reason' => trim($reason),
                'rejected_by' => $actor->id,
                'rejected_at' => now(),
            ]);

            $this->activityLogger->log(
                action: 'sale.rejected',
                description: "Rejected {$sale->reference_number}",
                subject: $sale,
                user: $actor,
                locationId: $sale->location_id,
                properties: ['rejection_reason' => trim($reason)],
            );

            return $sale->fresh(['items.product.unit', 'location', 'rejector']);
        });
    }

    public function mustAwaitApproval(User $actor): bool
    {
        return Setting::salesRequireApproval() && ! $actor->canApproveChalan();
    }

    public function cancel(Sale $sale, User $actor): Sale
    {
        return DB::transaction(function () use ($sale, $actor) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === SaleStatus::Cancelled) {
                throw new RuntimeException('Transaction is already cancelled.');
            }

            if ($sale->inventoryHasBeenPosted() && $sale->status === SaleStatus::Completed) {
                $this->reverseInventory($sale, $actor, 'Cancellation stock restore');
            }

            $sale->update([
                'status' => SaleStatus::Cancelled,
                'inventory_posted_at' => null,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
            ]);

            $this->activityLogger->log(
                action: 'sale.cancelled',
                description: "Cancelled {$sale->reference_number}",
                subject: $sale,
                user: $actor,
                locationId: $sale->location_id,
            );

            return $sale->fresh(['items.product.unit', 'location']);
        });
    }

    private function reverseInventory(Sale $sale, User $actor, string $note): void
    {
        $sale->loadMissing('items');

        if ($sale->items->isEmpty()) {
            return;
        }

        $this->inventoryService->applyInboundLines(
            locationId: $sale->location_id,
            lines: $sale->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'notes' => $note.' '.$sale->reference_number,
            ])->all(),
            type: $sale->transaction_type->inventoryReturnType(),
            source: $sale,
            actor: $actor,
        );
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<int, array{product_id:int, quantity:float|int|string, unit_price?:float|int|string|null}>  $items
     */
    private function persistNew(array $header, array $items, User $actor): Sale
    {
        $type = $this->resolveType($header['transaction_type'] ?? SaleTransactionType::Sale->value);
        $prepared = $this->prepareItems((int) $header['location_id'], $items, $header);

        $workerIds = $this->normalizeWorkerIds($header['worker_ids'] ?? [], (int) $header['location_id']);

        $sale = new Sale([
            'location_id' => $header['location_id'],
            'sale_date' => $header['sale_date'],
            'status' => SaleStatus::Draft,
            'transaction_type' => $type,
            'customer_name' => $header['customer_name'] ?? null,
            'customer_phone' => $header['customer_phone'] ?? null,
            'responsible_employee' => $this->workerNames($workerIds) ?: ($header['responsible_employee'] ?? null),
            'subtotal' => $prepared['subtotal'],
            'discount_amount' => $prepared['discount'],
            'total_amount' => $prepared['total'],
            'created_by' => $actor->id,
            'notes' => $header['notes'] ?? null,
        ]);
        $sale->save();

        foreach ($prepared['lines'] as $line) {
            $sale->items()->create($line);
        }

        $sale->workers()->sync($workerIds);

        $this->activityLogger->log(
            action: 'sale.created',
            description: "Created {$sale->reference_number}",
            subject: $sale,
            user: $actor,
            locationId: $sale->location_id,
            properties: ['transaction_type' => $type->value],
        );

        return $sale;
    }

    /**
     * @param  array<int|string>  $workerIds
     * @return list<int>
     */
    private function normalizeWorkerIds(array $workerIds, int $locationId): array
    {
        $ids = collect($workerIds)
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return Worker::query()
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $workerIds
     */
    private function workerNames(array $workerIds): ?string
    {
        if ($workerIds === []) {
            return null;
        }

        $names = Worker::query()
            ->whereIn('id', $workerIds)
            ->orderBy('name')
            ->pluck('name')
            ->filter()
            ->implode(', ');

        return $names !== '' ? $names : null;
    }

    /**
     * @param  array<int, array{product_id:int, quantity:float|int|string, unit_price?:float|int|string|null}>  $items
     * @param  array<string, mixed>  $header
     * @return array{lines: array<int, array<string, mixed>>, subtotal: string, discount: string, total: string}
     */
    private function prepareItems(int $locationId, array $items, array $header): array
    {
        if ($items === []) {
            throw new InvalidArgumentException('Add at least one product.');
        }

        $productIds = collect($items)->pluck('product_id');
        if ($productIds->count() !== $productIds->unique()->count()) {
            throw new InvalidArgumentException('Duplicate products are not allowed on one transaction.');
        }

        $type = $this->resolveType($header['transaction_type'] ?? SaleTransactionType::Sale->value);
        $lines = [];
        $subtotal = '0.00';

        foreach ($items as $item) {
            $product = Product::query()->with('unit')->findOrFail($item['product_id']);
            $qty = number_format((float) $item['quantity'], 3, '.', '');

            if (bccomp($qty, '0', 3) <= 0) {
                throw new InvalidArgumentException('Quantity must be greater than zero.');
            }

            $unitPrice = array_key_exists('unit_price', $item) && $item['unit_price'] !== null && $item['unit_price'] !== ''
                ? number_format((float) $item['unit_price'], 2, '.', '')
                : $this->pricingService->requireSellingPrice($locationId, $product->id);

            $lineTotal = bcmul($qty, $unitPrice, 2);
            $subtotal = bcadd($subtotal, $lineTotal, 2);

            $lines[] = [
                'product_id' => $product->id,
                'unit_name' => $product->unit?->abbreviation ?? $product->unit?->name,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        // Distribution is not sales revenue — totals still stored for value tracking,
        // but discount applies only to sales.
        $discount = $type->isRevenue()
            ? number_format((float) ($header['discount_amount'] ?? 0), 2, '.', '')
            : '0.00';

        $total = bcsub($subtotal, $discount, 2);
        if (bccomp($total, '0', 2) < 0) {
            throw new InvalidArgumentException('Discount cannot exceed subtotal.');
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
        ];
    }

    private function resolveType(SaleTransactionType|string $type): SaleTransactionType
    {
        return $type instanceof SaleTransactionType
            ? $type
            : SaleTransactionType::from($type);
    }
}
