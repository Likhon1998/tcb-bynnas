<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Services\ActivityLogger;
use App\Services\PricingService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly PricingService $pricingService,
    ) {
    }

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'unit', 'brand'])
            ->withSum('inventories as total_stock', 'quantity_on_hand')
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->category($request->string('category')->toString())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => ProductCategory::query()->orderBy('name')->get(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'category' => $request->string('category')->toString(),
            ],
            'summary' => [
                'total' => Product::query()->count(),
                'active' => Product::query()->where('is_active', true)->count(),
                'inactive' => Product::query()->where('is_active', false)->count(),
                'categories' => ProductCategory::query()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        ProductUnit::ensureBaseUnits();

        return view('products.create', [
            'categories' => ProductCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => ProductUnit::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => ProductBrand::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::query()->create($data);
        $this->pricingService->applyCatalogSellingPrice($product, $request->user());

        // Intentionally do not create location inventory rows on product creation.

        $this->activityLogger->log(
            action: 'product.created',
            description: "Created product {$product->name}",
            subject: $product,
            user: $request->user(),
            properties: $product->only(['name', 'sku', 'is_active']),
            request: $request,
        );

        return redirect()
            ->route('products.show', $product)
            ->with('status', __('Product created successfully. Stock was not auto-created.'));
    }

    public function show(Request $request, Product $product): View
    {
        $product->load(['category', 'unit', 'brand']);

        $inventories = LocationAccess::accessibleLocations($request->user())
            ->map(function (Location $location) use ($product) {
                $inventory = LocationInventory::query()
                    ->where('location_id', $location->id)
                    ->where('product_id', $product->id)
                    ->first();

                $price = $product->locationPrices()
                    ->where('location_id', $location->id)
                    ->first();

                return [
                    'location' => $location,
                    'quantity_on_hand' => $inventory?->quantity_on_hand ?? 0,
                    'selling_price' => (($price?->selling_price !== null && bccomp((string) $price->selling_price, '0', 2) > 0)
                        ? $price->selling_price
                        : $product->resolvedPrimarySellPrice()),
                    'cost_price' => $price?->cost_price,
                    'has_stock_record' => (bool) $inventory,
                ];
            });

        $totalStock = $inventories->sum(fn (array $row) => (float) $row['quantity_on_hand']);

        if ($request->boolean('modal')) {
            return view('products._detail-modal', [
                'product' => $product,
                'inventories' => $inventories->take(10)->values(),
                'totalStock' => $totalStock,
            ]);
        }

        return view('products.show', [
            'product' => $product,
            'inventories' => $inventories,
            'totalStock' => $totalStock,
        ]);
    }

    public function edit(Product $product): View
    {
        $product->loadMissing(['category', 'unit', 'brand']);

        $categories = ProductCategory::query()->where('is_active', true)->orderBy('name')->get();
        if ($product->category && $categories->where('id', $product->product_category_id)->isEmpty()) {
            $categories->prepend($product->category);
        }

        ProductUnit::ensureBaseUnits();

        $units = ProductUnit::query()->where('is_active', true)->orderBy('name')->get();
        if ($product->unit && $units->where('id', $product->product_unit_id)->isEmpty()) {
            $units->prepend($product->unit);
        }

        $brands = ProductBrand::query()->where('is_active', true)->orderBy('name')->get();
        if ($product->brand && $brands->where('id', $product->product_brand_id)->isEmpty()) {
            $brands->prepend($product->brand);
        }

        return view('products.edit', [
            'product' => $product,
            'categories' => $categories,
            'units' => $units,
            'brands' => $brands,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $previousSellingPrice = $product->default_selling_price;
        $data = $request->safe()->except(['image', 'remove_image']);

        if ($request->boolean('remove_image') && $product->image_path) {
            Storage::disk('public')->delete($product->image_path);
            $data['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }

            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        // Product updates never touch location_inventories.
        $product->update($data);
        $this->pricingService->applyCatalogSellingPrice($product->fresh(), $request->user(), $previousSellingPrice);

        $this->activityLogger->log(
            action: 'product.updated',
            description: "Updated product {$product->name}",
            subject: $product,
            user: $request->user(),
            properties: $product->only(['name', 'sku', 'is_active']),
            request: $request,
        );

        return redirect()
            ->route('products.show', $product)
            ->with('status', __('Product updated successfully. Existing inventory was not modified.'));
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $product->update(['is_active' => false]);
        $product->delete();

        $this->activityLogger->log(
            action: 'product.deleted',
            description: "Soft-deleted product {$product->name}",
            subject: $product,
            user: $request->user(),
            properties: ['sku' => $product->sku],
            request: $request,
        );

        return redirect()
            ->route('products.index')
            ->with('status', __('Product deleted. Historical inventory and transactions were preserved.'));
    }

    public function toggleStatus(Request $request, Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        $state = $product->is_active ? 'activated' : 'deactivated';

        $this->activityLogger->log(
            action: 'product.status_toggled',
            description: "Product {$product->name} was {$state}",
            subject: $product,
            user: $request->user(),
            properties: ['is_active' => $product->is_active],
            request: $request,
        );

        return back()->with('status', __('Product :state successfully.', ['state' => __($state)]));
    }
}
