<?php

namespace App\Http\Controllers;

use App\Enums\InventoryTransactionType;
use App\Http\Requests\Inventory\StoreOpeningStockRequest;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Models\InventoryLot;
use App\Models\InventoryTransaction;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\InventoryLedgerService;
use App\Services\StockAdjustmentService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryLedgerService $ledgerService,
        private readonly StockAdjustmentService $adjustmentService,
    ) {
    }

    public function index(Request $request): View
    {
        $view = $request->string('view')->toString() ?: 'combined';
        $locations = LocationAccess::accessibleLocations($request->user());
        $products = Product::query()->with('unit')->where('is_active', true)->orderBy('name')->get();
        $categories = ProductCategory::query()->orderBy('name')->get();

        $filters = [
            'view' => $view,
            'search' => $request->string('search')->toString(),
            'location_id' => (string) (LocationAccess::forceLocationId($request->user(), $request->string('location_id')->toString() ?: null) ?? ''),
            'product_id' => $request->string('product_id')->toString(),
            'category' => $request->string('category')->toString(),
            'stock' => $request->string('stock')->toString(),
        ];

        $matrix = null;
        $rows = null;
        $locationFocus = null;
        $productFocus = null;

        if ($view === 'location') {
            $locationFocus = filled($filters['location_id'])
                ? $locations->firstWhere('id', $filters['location_id'])
                : $locations->first();

            if ($locationFocus) {
                $filters['location_id'] = (string) $locationFocus->id;
                $rows = LocationAccess::constrain(LocationInventory::query(), $request->user())
                    ->with(['product.unit', 'location'])
                    ->where('location_id', $locationFocus->id)
                    ->search($filters['search'])
                    ->when($filters['category'], function ($query) use ($filters) {
                        $query->whereHas('product', fn ($q) => $q->category($filters['category']));
                    })
                    ->when($filters['stock'] === 'low', fn ($q) => $q->lowStock())
                    ->when($filters['stock'] === 'positive', fn ($q) => $q->where('quantity_on_hand', '>', 0))
                    ->when($filters['stock'] === 'zero', fn ($q) => $q->where('quantity_on_hand', '=', 0))
                    ->orderBy(
                        Product::query()
                            ->select('name')
                            ->whereColumn('products.id', 'location_inventories.product_id')
                    )
                    ->paginate(20)
                    ->withQueryString();
            }
        } elseif ($view === 'product') {
            $productFocus = filled($filters['product_id'])
                ? Product::query()->with('unit')->find($filters['product_id'])
                : $products->first();

            if ($productFocus) {
                $filters['product_id'] = (string) $productFocus->id;
                $rows = $locations
                    ->map(function (Location $location) use ($productFocus) {
                        $inventory = LocationInventory::query()
                            ->where('location_id', $location->id)
                            ->where('product_id', $productFocus->id)
                            ->first();

                        return [
                            'location' => $location,
                            'inventory' => $inventory,
                            'quantity_on_hand' => $inventory?->quantity_on_hand ?? '0.000',
                            'is_low' => $inventory
                                ? $inventory->setRelation('product', $productFocus)->isLowStock()
                                : bccomp((string) ($productFocus->reorder_level ?? 0), '0', 3) > 0,
                        ];
                    });
            }
        } else {
            $matrix = $this->ledgerService->combinedMatrix(
                $locations,
                $filters['search'] ?: null,
                filled($filters['category']) ? (int) $filters['category'] : null,
            );
        }

        $lowStockCount = LocationAccess::constrain(LocationInventory::query()->lowStock(), $request->user())->count();

        return view('inventory.index', [
            'viewMode' => $view,
            'locations' => $locations,
            'products' => $products,
            'categories' => $categories,
            'filters' => $filters,
            'matrix' => $matrix,
            'rows' => $rows,
            'locationFocus' => $locationFocus,
            'productFocus' => $productFocus,
            'summary' => [
                'locations' => $locations->count(),
                'skus' => LocationAccess::constrain(LocationInventory::query(), $request->user())->select('product_id')->distinct()->count('product_id'),
                'rows' => LocationAccess::constrain(LocationInventory::query(), $request->user())->count(),
                'low_stock' => $lowStockCount,
            ],
        ]);
    }

    public function show(Request $request, Location $location, Product $product): View
    {
        LocationAccess::assertCanAccess($request->user(), $location->id);

        $dateFrom = $request->string('date_from')->toString() ?: null;
        $dateTo = $request->string('date_to')->toString() ?: null;
        $asModal = $request->boolean('modal');

        $inventory = LocationInventory::query()
            ->where('location_id', $location->id)
            ->where('product_id', $product->id)
            ->first();

        $summary = $this->ledgerService->periodSummary(
            $location->id,
            $product->id,
            $dateFrom,
            $dateTo,
        );

        $historyQuery = InventoryTransaction::query()
            ->with(['creator', 'source'])
            ->where('location_id', $location->id)
            ->where('product_id', $product->id)
            ->dateBetween($dateFrom, $dateTo)
            ->latest('occurred_at')
            ->latest('id');

        if ($asModal) {
            return view('inventory._detail-modal', [
                'location' => $location,
                'product' => $product->load('unit'),
                'inventory' => $inventory,
                'summary' => $summary,
                'history' => $historyQuery->limit(12)->get(),
            ]);
        }

        $history = $historyQuery
            ->paginate(25)
            ->withQueryString();

        return view('inventory.show', [
            'location' => $location,
            'product' => $product->load('unit'),
            'inventory' => $inventory,
            'summary' => $summary,
            'history' => $history,
            'filters' => [
                'date_from' => $dateFrom ?? '',
                'date_to' => $dateTo ?? '',
            ],
        ]);
    }

    public function ledger(Request $request): View
    {
        $forcedLocationId = LocationAccess::forceLocationId($request->user(), $request->string('location_id')->toString() ?: null);

        $transactions = LocationAccess::constrain(InventoryTransaction::query(), $request->user())
            ->with(['location', 'product.unit', 'creator'])
            ->search($request->string('search')->trim()->toString())
            ->location($forcedLocationId ? (string) $forcedLocationId : $request->string('location_id')->toString())
            ->product($request->string('product_id')->toString())
            ->type($request->string('type')->toString())
            ->dateBetween(
                $request->string('date_from')->toString() ?: null,
                $request->string('date_to')->toString() ?: null,
            )
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('inventory.ledger', [
            'transactions' => $transactions,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'products' => Product::query()->orderBy('name')->get(),
            'types' => InventoryTransactionType::cases(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'location_id' => $forcedLocationId ? (string) $forcedLocationId : $request->string('location_id')->toString(),
                'product_id' => $request->string('product_id')->toString(),
                'type' => $request->string('type')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
        ]);
    }

    public function lowStock(Request $request): View
    {
        $forcedLocationId = LocationAccess::forceLocationId($request->user(), $request->integer('location_id') ?: null);

        return view('inventory.low-stock', [
            'rows' => $this->ledgerService->lowStockRows($forcedLocationId),
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'filters' => [
                'location_id' => $forcedLocationId ? (string) $forcedLocationId : $request->string('location_id')->toString(),
            ],
        ]);
    }

    public function expiry(Request $request): View
    {
        $forcedLocationId = LocationAccess::forceLocationId($request->user(), $request->integer('location_id') ?: null);
        $status = $request->string('status')->toString() ?: 'all';

        $query = LocationAccess::constrain(
            InventoryLot::query()->with(['product.unit', 'location'])->activeQty(),
            $request->user()
        )->orderBy('expires_on');

        if ($forcedLocationId) {
            $query->where('location_id', $forcedLocationId);
        }

        $query = match ($status) {
            'expired' => $query->expired(),
            'soon' => $query->expiringSoon(),
            'ok' => $query->whereDate('expires_on', '>', now()->addDays(InventoryLot::NEAR_DAYS)->toDateString()),
            default => $query,
        };

        return view('inventory.expiry', [
            'lots' => $query->paginate(40)->withQueryString(),
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'filters' => [
                'location_id' => $forcedLocationId ? (string) $forcedLocationId : $request->string('location_id')->toString(),
                'status' => $status,
            ],
        ]);
    }

    public function createOpening(Request $request): View
    {
        return view('inventory.opening', $this->formOptions($request->user()));
    }

    public function storeOpening(StoreOpeningStockRequest $request): RedirectResponse
    {
        try {
            $adjustment = $this->adjustmentService->recordOpeningStock(
                locationId: (int) $request->validated('location_id'),
                lines: array_values($request->validated('items')),
                actor: $request->user(),
                notes: $request->validated('notes'),
                adjustmentDate: $request->validated('adjustment_date'),
            );
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('inventory.ledger', ['location_id' => $adjustment->location_id])
            ->with('status', __('Opening stock posted as :ref. Ledger updated.', ['ref' => $adjustment->reference_number]));
    }

    public function createAdjustment(Request $request): View
    {
        return view('inventory.adjust', $this->formOptions($request->user()));
    }

    public function storeAdjustment(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $allowNegative = $request->boolean('allow_negative');

        try {
            if ($data['mode'] === 'damage') {
                $adjustment = $this->adjustmentService->recordDamage(
                    locationId: (int) $data['location_id'],
                    lines: array_values($data['items']),
                    actor: $request->user(),
                    notes: $data['notes'] ?? null,
                    adjustmentDate: $data['adjustment_date'],
                    allowNegative: $allowNegative,
                );
            } else {
                $lines = collect($data['items'])->map(function (array $item) {
                    $qty = (float) $item['quantity'];

                    return [
                        'product_id' => $item['product_id'],
                        'quantity_change' => ($item['direction'] ?? 'in') === 'out' ? -$qty : $qty,
                        'reason' => $item['notes'] ?? null,
                    ];
                })->all();

                $adjustment = $this->adjustmentService->recordAdjustment(
                    locationId: (int) $data['location_id'],
                    lines: $lines,
                    actor: $request->user(),
                    reason: $data['reason'] ?? null,
                    notes: $data['notes'] ?? null,
                    adjustmentDate: $data['adjustment_date'],
                    allowNegative: $allowNegative,
                );
            }
        } catch (RuntimeException|Throwable $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('inventory.ledger', ['location_id' => $adjustment->location_id])
            ->with('status', __('Stock movement :ref posted to the ledger.', ['ref' => $adjustment->reference_number]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?User $user = null): array
    {
        return [
            'locations' => LocationAccess::accessibleLocations($user)->filter(fn (Location $l) => $l->is_active)->values(),
            'products' => Product::query()->with('unit')->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
