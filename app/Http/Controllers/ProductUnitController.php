<?php

namespace App\Http\Controllers;

use App\Models\ProductUnit;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductUnitController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(): View
    {
        $units = ProductUnit::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('product-units.index', [
            'units' => $units,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge([
            'abbreviation' => $this->normalizeAbbreviation($request->input('abbreviation')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abbreviation' => [
                'required',
                'string',
                'max:20',
                Rule::unique('product_units', 'abbreviation'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'abbreviation.unique' => __('This unit abbreviation is already in use.'),
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        $unit = ProductUnit::query()->create($data);

        $this->activityLogger->log(
            action: 'product_unit.created',
            description: "Created unit {$unit->name}",
            subject: $unit,
            user: $request->user(),
            request: $request,
        );

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => __('Unit created successfully.'),
                'unit' => [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'abbreviation' => $unit->abbreviation,
                ],
            ], 201);
        }

        return back()->with('status', __('Unit created successfully.'));
    }

    public function update(Request $request, ProductUnit $productUnit): RedirectResponse
    {
        $request->merge([
            'abbreviation' => $this->normalizeAbbreviation($request->input('abbreviation')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abbreviation' => [
                'required',
                'string',
                'max:20',
                Rule::unique('product_units', 'abbreviation')->ignore($productUnit->id),
            ],
            'is_active' => ['required', 'boolean'],
        ], [
            'abbreviation.unique' => __('This unit abbreviation is already in use.'),
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $productUnit->update($data);

        $this->activityLogger->log(
            action: 'product_unit.updated',
            description: "Updated unit {$productUnit->name}",
            subject: $productUnit,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Unit updated successfully.'));
    }

    public function destroy(Request $request, ProductUnit $productUnit): RedirectResponse
    {
        if ($productUnit->products()->exists()) {
            return back()->withErrors([
                'unit' => 'Cannot delete a unit that is still used by products. Deactivate it instead.',
            ]);
        }

        $productUnit->delete();

        $this->activityLogger->log(
            action: 'product_unit.deleted',
            description: "Deleted unit {$productUnit->name}",
            subject: $productUnit,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Unit deleted successfully.'));
    }
}
