<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pricing\StoreLocationPriceRequest;
use App\Http\Requests\Pricing\UpdateLocationPriceRequest;
use App\Models\LocationProductPrice;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Services\PricingService;
use App\Support\LocationAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PricingController extends Controller
{
    public function __construct(private readonly PricingService $pricingService)
    {
    }

    public function index(Request $request): View
    {
        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->string('location_id')->toString() ?: null,
        );

        $prices = LocationAccess::constrain(LocationProductPrice::query(), $request->user())
            ->with(['location', 'product.unit'])
            ->search($request->string('search')->trim()->toString())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->product($request->string('product_id')->toString())
            ->status($request->string('status')->toString())
            ->latest('effective_from')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('pricing.index', [
            'prices' => $prices,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'products' => Product::query()->orderBy('name')->get(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'location_id' => $request->string('location_id')->toString(),
                'product_id' => $request->string('product_id')->toString(),
                'status' => $request->string('status')->toString(),
            ],
            'summary' => [
                'total' => LocationAccess::constrain(LocationProductPrice::query(), $request->user())->count(),
                'active' => LocationAccess::constrain(LocationProductPrice::query(), $request->user())->where('is_active', true)->count(),
                'inactive' => LocationAccess::constrain(LocationProductPrice::query(), $request->user())->where('is_active', false)->count(),
                'locations' => LocationAccess::constrain(LocationProductPrice::query(), $request->user())->distinct()->count('location_id'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->string('location_id')->toString() ?: null,
        );

        return view('pricing.create', [
            'locations' => LocationAccess::accessibleLocations($request->user())
                ->filter(fn ($l) => $l->is_active)
                ->values(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedLocationId' => (string) ($locationId ?? ''),
            'selectedProductId' => $request->string('product_id')->toString(),
        ]);
    }

    public function store(StoreLocationPriceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $price = $this->pricingService->setLocationPrice(
            locationId: (int) $data['location_id'],
            productId: (int) $data['product_id'],
            sellingPrice: $data['selling_price'],
            costPrice: $data['cost_price'] ?? null,
            actor: $request->user(),
            reason: $data['reason'] ?? 'Initial location price',
            effectiveFrom: $data['effective_from'],
            isActive: $request->boolean('is_active', true),
        );

        return redirect()
            ->route('pricing.show', $price)
            ->with('status', __('Location price saved. History recorded.'));
    }

    public function show(Request $request, LocationProductPrice $locationProductPrice): View
    {
        LocationAccess::assertCanAccess($request->user(), $locationProductPrice->location_id);

        $locationProductPrice->load(['location', 'product.unit']);

        $historyQuery = PriceHistory::query()
            ->with('changer')
            ->where('location_id', $locationProductPrice->location_id)
            ->where('product_id', $locationProductPrice->product_id)
            ->latest('changed_at')
            ->latest('id');

        if ($request->boolean('modal')) {
            return view('pricing._detail-modal', [
                'price' => $locationProductPrice,
                'history' => $historyQuery->limit(10)->get(),
            ]);
        }

        return view('pricing.show', [
            'price' => $locationProductPrice,
            'history' => $historyQuery->paginate(20),
        ]);
    }

    public function edit(Request $request, LocationProductPrice $locationProductPrice): View
    {
        LocationAccess::assertCanAccess($request->user(), $locationProductPrice->location_id);

        $locationProductPrice->load(['location', 'product']);

        return view('pricing.edit', [
            'price' => $locationProductPrice,
        ]);
    }

    public function update(UpdateLocationPriceRequest $request, LocationProductPrice $locationProductPrice): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $locationProductPrice->location_id);

        $data = $request->validated();

        $updated = $this->pricingService->setLocationPrice(
            locationId: $locationProductPrice->location_id,
            productId: $locationProductPrice->product_id,
            sellingPrice: $data['selling_price'],
            costPrice: $data['cost_price'] ?? $locationProductPrice->cost_price,
            actor: $request->user(),
            reason: $data['reason'] ?? 'Price update',
            effectiveFrom: $data['effective_from'],
            isActive: $request->boolean('is_active', $locationProductPrice->is_active),
        );

        return redirect()
            ->route('pricing.show', $updated)
            ->with('status', __('Price updated. Previous values were written to price history. Historical sales were not changed.'));
    }

    public function history(Request $request): View
    {
        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->string('location_id')->toString() ?: null,
        );

        $history = LocationAccess::constrain(PriceHistory::query(), $request->user())
            ->with(['location', 'product', 'changer'])
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->product($request->string('product_id')->toString())
            ->latest('changed_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('pricing.history', [
            'history' => $history,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'products' => Product::query()->orderBy('name')->get(),
            'filters' => [
                'location_id' => $request->string('location_id')->toString(),
                'product_id' => $request->string('product_id')->toString(),
            ],
        ]);
    }

    public function toggleStatus(Request $request, LocationProductPrice $locationProductPrice): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $locationProductPrice->location_id);

        $updated = $this->pricingService->toggleStatus($locationProductPrice, $request->user());

        return back()->with(
            'status',
            $updated->is_active
                ? __('Price activated for sales.')
                : __('Price deactivated. It will not be offered for new sales.')
        );
    }

    public function current(Request $request): JsonResponse
    {
        $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'product_id' => ['required', 'exists:products,id'],
        ]);

        $locationId = (int) $request->input('location_id');
        $productId = (int) $request->input('product_id');
        $price = $this->pricingService->currentPrice($locationId, $productId);
        $resolved = $this->pricingService->resolvedSalePrices($locationId, $productId);

        return response()->json([
            'selling_price' => $resolved['base'],
            'pack_selling_price' => $resolved['pack'],
            'piece_selling_price' => $resolved['piece'],
            'cost_price' => $price?->cost_price,
            'effective_from' => $price?->effective_from?->toDateString(),
            'is_active' => $resolved['base'] !== null || $resolved['pack'] !== null,
        ]);
    }
}
