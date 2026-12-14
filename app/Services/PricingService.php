<?php

namespace App\Services;

use App\Models\Location;
use App\Models\LocationProductPrice;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PricingService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function setLocationPrice(
        int $locationId,
        int $productId,
        string|float $sellingPrice,
        string|float|null $costPrice = null,
        ?User $actor = null,
        ?string $reason = null,
        CarbonInterface|string|null $effectiveFrom = null,
        bool $isActive = true,
    ): LocationProductPrice {
        return DB::transaction(function () use (
            $locationId,
            $productId,
            $sellingPrice,
            $costPrice,
            $actor,
            $reason,
            $effectiveFrom,
            $isActive,
        ) {
            if (bccomp((string) $sellingPrice, '0', 2) < 0) {
                throw new InvalidArgumentException('Selling price cannot be negative.');
            }

            $product = Product::query()->findOrFail($productId);
            $resolvedCost = $costPrice ?? $product->default_cost ?? 0;

            $price = LocationProductPrice::query()
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $price) {
                $price = new LocationProductPrice([
                    'location_id' => $locationId,
                    'product_id' => $productId,
                ]);
            }

            $oldCost = $price->exists ? $price->cost_price : null;
            $oldSell = $price->exists ? $price->selling_price : null;
            $wasActive = $price->exists ? (bool) $price->is_active : null;

            $effective = $effectiveFrom
                ? ($effectiveFrom instanceof CarbonInterface ? $effectiveFrom : Carbon::parse($effectiveFrom))
                : now();

            $price->fill([
                'cost_price' => $resolvedCost,
                'selling_price' => $sellingPrice,
                'effective_from' => $effective,
                'is_active' => $isActive,
            ]);
            $price->save();

            $priceChanged = (string) $oldCost !== (string) $price->cost_price
                || (string) $oldSell !== (string) $price->selling_price
                || $wasActive !== $price->is_active
                || $oldSell === null;

            if ($priceChanged) {
                PriceHistory::query()->create([
                    'location_id' => $locationId,
                    'product_id' => $productId,
                    'old_cost_price' => $oldCost,
                    'new_cost_price' => $price->cost_price,
                    'old_selling_price' => $oldSell,
                    'new_selling_price' => $price->selling_price,
                    'changed_by' => $actor?->id,
                    'reason' => $reason ?: ($oldSell === null ? 'Initial location price' : 'Price update'),
                    'changed_at' => now(),
                ]);

                $this->activityLogger->log(
                    action: $oldSell === null ? 'pricing.created' : 'price.changed',
                    description: sprintf(
                        'Set %s price at location #%d to %s',
                        $product->name,
                        $locationId,
                        number_format((float) $price->selling_price, 2, '.', '')
                    ),
                    old: $oldSell === null ? null : ['selling_price' => $oldSell],
                    new: ['selling_price' => number_format((float) $price->selling_price, 2, '.', '')],
                    subject: $price,
                    user: $actor,
                    locationId: $locationId,
                    properties: [
                        'product_id' => $productId,
                        'old_selling_price' => $oldSell,
                        'new_selling_price' => $price->selling_price,
                        'is_active' => $price->is_active,
                    ],
                );
            }

            return $price->refresh();
        });
    }

    /**
     * Copy the catalog selling price onto locations that still use the previous default.
     */
    public function applyCatalogSellingPrice(Product $product, ?User $actor = null, string|float|null $previousDefault = null): void
    {
        $price = number_format((float) $product->default_selling_price, 2, '.', '');

        if (bccomp($price, '0', 2) <= 0) {
            return;
        }

        $previous = $previousDefault !== null
            ? number_format((float) $previousDefault, 2, '.', '')
            : null;

        $locationIds = Location::query()->where('is_active', true)->pluck('id');

        foreach ($locationIds as $locationId) {
            $existing = LocationProductPrice::query()
                ->where('location_id', $locationId)
                ->where('product_id', $product->id)
                ->first();

            if (! $existing) {
                $this->setLocationPrice(
                    locationId: (int) $locationId,
                    productId: $product->id,
                    sellingPrice: $price,
                    actor: $actor,
                    reason: 'Catalog selling price',
                );

                continue;
            }

            $current = number_format((float) $existing->selling_price, 2, '.', '');
            $matchesPrevious = $previous !== null && bccomp($current, $previous, 2) === 0;
            $isZero = bccomp($current, '0', 2) === 0;

            if ($matchesPrevious || $isZero) {
                $this->setLocationPrice(
                    locationId: (int) $locationId,
                    productId: $product->id,
                    sellingPrice: $price,
                    costPrice: $existing->cost_price,
                    actor: $actor,
                    reason: 'Catalog selling price update',
                    isActive: true,
                );
            }
        }
    }

    /**
     * Location price when set, otherwise the product catalog selling price.
     */
    public function resolvedSellingPrice(int $locationId, int $productId): ?string
    {
        $price = $this->currentSellingPrice($locationId, $productId, requireActive: true);

        if ($price !== null && bccomp($price, '0', 2) > 0) {
            return $price;
        }

        $default = Product::query()->whereKey($productId)->value('default_selling_price');

        if ($default !== null && bccomp((string) $default, '0', 2) > 0) {
            return number_format((float) $default, 2, '.', '');
        }

        return $price;
    }

    /**
     * @return array{base: ?string, pack: ?string, piece: ?string}
     */
    public function resolvedSalePrices(int $locationId, int $productId): array
    {
        $product = Product::query()->with('unit')->find($productId);
        $base = $this->resolvedSellingPrice($locationId, $productId);

        if (! $product) {
            return ['base' => $base, 'pack' => null, 'piece' => null];
        }

        $pack = $product->default_pack_selling_price;
        if ($pack !== null && bccomp((string) $pack, '0', 2) > 0) {
            $pack = number_format((float) $pack, 2, '.', '');
        } elseif ($base !== null) {
            $pack = number_format((float) $base * $product->cartonToBaseFactor(), 2, '.', '');
        } else {
            $pack = null;
        }

        $pieces = max(1, (int) $product->pieces_per_carton);
        $piece = null;
        if ($pieces > 1 && $pack !== null) {
            $piece = number_format(((float) $pack) / $pieces, 2, '.', '');
        } elseif ($pieces > 1 && $base !== null) {
            $piece = number_format((float) $base * max(0.001, (float) $product->base_qty_per_piece), 2, '.', '');
        }

        return [
            'base' => $base,
            'pack' => $pack,
            'piece' => $piece,
        ];
    }

    /**
     * Latest applicable selling price for a location/product (for new sales).
     * Does not fall back to a global catalog price across locations.
     */
    public function currentSellingPrice(int $locationId, int $productId, bool $requireActive = true): ?string
    {
        $query = LocationProductPrice::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId);

        if ($requireActive) {
            $query->where('is_active', true);
        }

        $price = $query->value('selling_price');

        return $price !== null
            ? number_format((float) $price, 2, '.', '')
            : null;
    }

    /**
     * @throws RuntimeException when no active location price exists
     */
    public function requireSellingPrice(int $locationId, int $productId): string
    {
        $price = $this->resolvedSellingPrice($locationId, $productId);

        if ($price === null) {
            throw new RuntimeException('No selling price is set for this product. Enter a unit price or set the product selling price.');
        }

        return $price;
    }

    public function currentPrice(int $locationId, int $productId): ?LocationProductPrice
    {
        return LocationProductPrice::query()
            ->with(['location', 'product'])
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->first();
    }

    public function toggleStatus(LocationProductPrice $price, ?User $actor = null): LocationProductPrice
    {
        return DB::transaction(function () use ($price, $actor) {
            $price = LocationProductPrice::query()->whereKey($price->id)->lockForUpdate()->firstOrFail();
            $oldSell = $price->selling_price;

            $price->update([
                'is_active' => ! $price->is_active,
            ]);

            PriceHistory::query()->create([
                'location_id' => $price->location_id,
                'product_id' => $price->product_id,
                'old_cost_price' => $price->cost_price,
                'new_cost_price' => $price->cost_price,
                'old_selling_price' => $oldSell,
                'new_selling_price' => $price->selling_price,
                'changed_by' => $actor?->id,
                'reason' => $price->is_active ? 'Price activated' : 'Price deactivated',
                'changed_at' => now(),
            ]);

            $this->activityLogger->log(
                action: 'pricing.status_toggled',
                description: ($price->is_active ? 'Activated' : 'Deactivated')." price #{$price->id}",
                subject: $price,
                user: $actor,
                locationId: $price->location_id,
            );

            return $price->fresh();
        });
    }
}
