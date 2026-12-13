<?php

namespace App\Services;

use App\Models\InventoryLot;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InventoryLotService
{
    public function recordInbound(
        int $locationId,
        int $productId,
        string|float|int $quantity,
        string $expiresOn,
        ?User $actor = null,
        ?Model $source = null,
    ): InventoryLot {
        return InventoryLot::query()->create([
            'location_id' => $locationId,
            'product_id' => $productId,
            'expires_on' => $expiresOn,
            'quantity' => $quantity,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'created_by' => $actor?->id,
        ]);
    }
}
