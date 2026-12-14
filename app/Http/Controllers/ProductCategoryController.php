<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(): View
    {
        $categories = ProductCategory::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        return view('product-categories.index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['name'] = trim($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $wantsJson = $request->expectsJson() || $request->wantsJson() || $request->ajax();

        $existing = ProductCategory::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
            ->first();

        if ($existing) {
            if ($wantsJson) {
                return response()->json([
                    'message' => __('Category already exists.'),
                    'category' => [
                        'id' => $existing->id,
                        'name' => $existing->name,
                    ],
                ]);
            }

            return back()
                ->withInput()
                ->withErrors(['name' => __('This category already exists.')]);
        }

        $category = ProductCategory::query()->create($data);

        $this->activityLogger->log(
            action: 'product_category.created',
            description: "Created category {$category->name}",
            subject: $category,
            user: $request->user(),
            request: $request,
        );

        if ($wantsJson) {
            return response()->json([
                'message' => __('Category created successfully.'),
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                ],
            ], 201);
        }

        return back()->with('status', __('Category created successfully.'));
    }

    public function update(Request $request, ProductCategory $productCategory): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $productCategory->update($data);

        $this->activityLogger->log(
            action: 'product_category.updated',
            description: "Updated category {$productCategory->name}",
            subject: $productCategory,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Category updated successfully.'));
    }

    public function destroy(Request $request, ProductCategory $productCategory): RedirectResponse
    {
        if ($productCategory->products()->exists()) {
            return back()->withErrors([
                'category' => 'Cannot delete a category that still has products. Deactivate it instead.',
            ]);
        }

        $productCategory->delete();

        $this->activityLogger->log(
            action: 'product_category.deleted',
            description: "Deleted category {$productCategory->name}",
            subject: $productCategory,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Category deleted successfully.'));
    }
}
