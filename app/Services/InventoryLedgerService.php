<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Models\InventoryTransaction;
use App\Models\LocationInventory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class InventoryLedgerService
{
    public function __construct(private readonly InventoryService $inventoryService)
    {
    }

    /**
     * Closing Stock = Opening + Stock In + Received - Sold - Distributed - Damaged - Wastage + Adjustments
     * Each ledger row contributes to exactly one bucket.
     *
     * @return array{
     *     opening: string,
     *     stock_in: string,
     *     received: string,
     *     sold: string,
     *     distributed: string,
     *     damaged: string,
     *     wastage: string,
     *     adjustments: string,
     *     stock_out: string,
     *     closing_calculated: string,
     *     quantity_on_hand: string,
     *     matches_on_hand: bool
     * }
     */
    public function periodSummary(
        int $locationId,
        int $productId,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $buckets = [
            'opening' => '0.000',
            'stock_in' => '0.000',
            'received' => '0.000',
            'sold' => '0.000',
            'sold_return' => '0.000',
            'distributed' => '0.000',
            'distributed_return' => '0.000',
            'damaged' => '0.000',
            'wastage' => '0.000',
            'adjustment_in' => '0.000',
            'adjustment_out' => '0.000',
        ];

        $rows = InventoryTransaction::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('occurred_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('occurred_at', '<=', $dateTo))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get(['type', 'quantity']);

        foreach ($rows as $row) {
            /** @var InventoryTransactionType $type */
            $type = $row->type;
            $bucket = $type->ledgerBucket();
            $absolute = $this->inventoryService->normalizeDecimal(abs((float) $row->quantity));
            $buckets[$bucket] = bcadd($buckets[$bucket], $absolute, 3);
        }

        $soldNet = bcsub($buckets['sold'], $buckets['sold_return'], 3);
        $distributedNet = bcsub($buckets['distributed'], $buckets['distributed_return'], 3);
        $adjustments = bcsub($buckets['adjustment_in'], $buckets['adjustment_out'], 3);
        $stockOut = bcadd(
            bcadd(bcadd($soldNet, $distributedNet, 3), $buckets['damaged'], 3),
            $buckets['wastage'],
            3
        );

        $closing = $buckets['opening'];
        $closing = bcadd($closing, $buckets['stock_in'], 3);
        $closing = bcadd($closing, $buckets['received'], 3);
        $closing = bcsub($closing, $soldNet, 3);
        $closing = bcsub($closing, $distributedNet, 3);
        $closing = bcsub($closing, $buckets['damaged'], 3);
        $closing = bcsub($closing, $buckets['wastage'], 3);
        $closing = bcadd($closing, $adjustments, 3);

        $onHand = $this->inventoryService->quantityOnHand($locationId, $productId);

        // When a date filter is applied, on-hand is current balance and may differ from period closing.
        $matches = ($dateFrom === null && $dateTo === null)
            ? bccomp($closing, $onHand, 3) === 0
            : true;

        return [
            'opening' => $buckets['opening'],
            'stock_in' => $buckets['stock_in'],
            'received' => $buckets['received'],
            'sold' => $soldNet,
            'distributed' => $distributedNet,
            'damaged' => $buckets['damaged'],
            'wastage' => $buckets['wastage'],
            'adjustments' => $adjustments,
            'stock_out' => $stockOut,
            'closing_calculated' => $closing,
            'quantity_on_hand' => $onHand,
            'matches_on_hand' => $matches,
        ];
    }

    /**
     * @return Collection<int, LocationInventory>
     */
    public function lowStockRows(?int $locationId = null): Collection
    {
        return LocationInventory::query()
            ->with(['location', 'product.unit'])
            ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId))
            ->whereHas('product', fn (Builder $query) => $query->where('is_active', true))
            ->lowStock()
            ->orderBy('quantity_on_hand')
            ->get();
    }

    /**
     * Combined matrix: products as rows, locations as columns.
     *
     * @param  Collection<int, \App\Models\Location>  $locations
     * @return array{rows: Collection<int, array{product: Product, stocks: array<int, string>, total: string, is_low: bool}>, location_totals: array<int, string>, grand_total: string}
     */
    public function combinedMatrix(Collection $locations, ?string $search = null, ?int $categoryId = null): array
    {
        $locationIds = $locations->pluck('id');

        $products = Product::query()
            ->with('unit')
            ->when($search, fn (Builder $q) => $q->search($search))
            ->when($categoryId, fn (Builder $q) => $q->category((string) $categoryId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $inventories = LocationInventory::query()
            ->whereIn('location_id', $locationIds)
            ->whereIn('product_id', $products->pluck('id'))
            ->get()
            ->groupBy('product_id');

        $locationTotals = [];
        foreach ($locationIds as $locationId) {
            $locationTotals[(int) $locationId] = '0.000';
        }

        $grandTotal = '0.000';

        $rows = $products->map(function (Product $product) use ($locations, $inventories, &$locationTotals, &$grandTotal) {
            $byLocation = $inventories->get($product->id, collect())->keyBy('location_id');
            $stocks = [];
            $total = '0.000';
            $isLow = false;

            foreach ($locations as $location) {
                $qty = $this->inventoryService->normalizeDecimal(
                    $byLocation->get($location->id)?->quantity_on_hand ?? 0
                );
                $stocks[$location->id] = $qty;
                $total = bcadd($total, $qty, 3);
                $locationTotals[$location->id] = bcadd($locationTotals[$location->id], $qty, 3);

                if (bccomp($qty, $this->inventoryService->normalizeDecimal($product->reorder_level ?? 0), 3) <= 0
                    && bccomp($this->inventoryService->normalizeDecimal($product->reorder_level ?? 0), '0', 3) > 0) {
                    $isLow = true;
                }
            }

            $grandTotal = bcadd($grandTotal, $total, 3);

            return [
                'product' => $product,
                'stocks' => $stocks,
                'total' => $total,
                'is_low' => $isLow,
            ];
        });

        return [
            'rows' => $rows,
            'location_totals' => $locationTotals,
            'grand_total' => $grandTotal,
        ];
    }
}
