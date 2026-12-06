<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Enums\TransferStatus;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockTransferService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<int, array{product_id:int, quantity:float|int|string}>  $items
     */
    public function create(array $header, array $items, User $actor): StockTransfer
    {
        if ($items === []) {
            throw new InvalidArgumentException('Add at least one product to transfer.');
        }

        $from = (int) $header['from_location_id'];
        $to = (int) $header['to_location_id'];

        if ($from === $to) {
            throw new InvalidArgumentException('Source and destination locations must differ.');
        }

        return DB::transaction(function () use ($header, $items, $actor, $from, $to) {
            $transfer = StockTransfer::query()->create([
                'from_location_id' => $from,
                'to_location_id' => $to,
                'transfer_date' => $header['transfer_date'] ?? now()->toDateString(),
                'status' => TransferStatus::InTransit,
                'driver_id' => $header['driver_id'] ?? null,
                'vehicle_id' => $header['vehicle_id'] ?? null,
                'created_by' => $actor->id,
                'notes' => $header['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $qty = number_format((float) $item['quantity'], 3, '.', '');
                if (bccomp($qty, '0', 3) <= 0) {
                    throw new InvalidArgumentException('Transfer quantity must be greater than zero.');
                }

                $transfer->items()->create([
                    'product_id' => (int) $item['product_id'],
                    'quantity' => $qty,
                ]);
            }

            $transfer->load('items');

            $this->inventoryService->applyOutboundLines(
                locationId: $from,
                lines: $transfer->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'notes' => 'Transfer out '.$transfer->reference_number,
                ])->all(),
                type: InventoryTransactionType::TransferOut,
                source: $transfer,
                actor: $actor,
            );

            $this->activityLogger->log(
                action: 'transfer.created',
                description: "Created stock transfer {$transfer->reference_number}",
                subject: $transfer,
                user: $actor,
                locationId: $from,
                module: 'Stock Transfers',
                reference: $transfer->reference_number,
                new: [
                    'from_location_id' => $from,
                    'to_location_id' => $to,
                    'items' => $transfer->items->map(fn ($i) => [
                        'product_id' => $i->product_id,
                        'quantity' => $i->quantity,
                    ])->all(),
                ],
            );

            return $transfer->fresh(['items.product', 'fromLocation', 'toLocation']);
        });
    }

    public function receive(StockTransfer $transfer, User $actor): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $actor) {
            $transfer = StockTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($transfer->status === TransferStatus::Completed) {
                throw new RuntimeException('This transfer has already been received.');
            }

            if ($transfer->status === TransferStatus::Cancelled) {
                throw new RuntimeException('Cancelled transfers cannot be received.');
            }

            $transfer->load('items');

            $this->inventoryService->applyInboundLines(
                locationId: $transfer->to_location_id,
                lines: $transfer->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'notes' => 'Transfer in '.$transfer->reference_number,
                ])->all(),
                type: InventoryTransactionType::TransferIn,
                source: $transfer,
                actor: $actor,
            );

            $transfer->update([
                'status' => TransferStatus::Completed,
                'completed_at' => now(),
            ]);

            $this->activityLogger->log(
                action: 'transfer.received',
                description: "Received stock transfer {$transfer->reference_number}",
                subject: $transfer,
                user: $actor,
                locationId: $transfer->to_location_id,
                module: 'Stock Transfers',
                reference: $transfer->reference_number,
            );

            return $transfer->fresh(['items.product', 'fromLocation', 'toLocation']);
        });
    }
}
