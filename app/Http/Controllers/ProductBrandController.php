<?php

namespace App\Http\Controllers;

use App\Models\ProductBrand;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductBrandController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(): View
    {
        $brands = ProductBrand::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('product-brands.index', [
            'brands' => $brands,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['name'] = trim($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        $wantsJson = $request->expectsJson() || $request->wantsJson() || $request->ajax();

        $existing = ProductBrand::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
            ->first();

        if ($existing) {
            if ($wantsJson) {
                return response()->json([
                    'message' => __('Brand already exists.'),
                    'brand' => [
                        'id' => $existing->id,
                        'name' => $existing->name,
                    ],
                ]);
            }

            return back()
                ->withInput()
                ->withErrors(['name' => __('This brand already exists.')]);
        }

        $brand = ProductBrand::query()->create($data);

        $this->activityLogger->log(
            action: 'product_brand.created',
            description: "Created brand {$brand->name}",
            subject: $brand,
            user: $request->user(),
            request: $request,
        );

        if ($wantsJson) {
            return response()->json([
                'message' => __('Brand created successfully.'),
                'brand' => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                ],
            ], 201);
        }

        return back()->with('status', __('Brand created successfully.'));
    }

    public function update(Request $request, ProductBrand $productBrand): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['name'] = trim($data['name']);
        $data['is_active'] = $request->boolean('is_active');

        $duplicate = ProductBrand::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
            ->where('id', '!=', $productBrand->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withInput()
                ->withErrors(['name' => __('This brand already exists.')]);
        }

        $productBrand->update($data);

        $this->activityLogger->log(
            action: 'product_brand.updated',
            description: "Updated brand {$productBrand->name}",
            subject: $productBrand,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Brand updated successfully.'));
    }

    public function destroy(Request $request, ProductBrand $productBrand): RedirectResponse
    {
        if ($productBrand->products()->exists()) {
            return back()->withErrors([
                'brand' => __('Cannot delete a brand that is still used by products. Deactivate it instead.'),
            ]);
        }

        $productBrand->delete();

        $this->activityLogger->log(
            action: 'product_brand.deleted',
            description: "Deleted brand {$productBrand->name}",
            subject: $productBrand,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Brand deleted successfully.'));
    }
}
