<?php

namespace App\Http\Controllers;

use App\Models\ProductUnit;
use App\Services\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
                Rule::unique('product_units', 'abbreviation')->whereNull('deleted_at'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'abbreviation.unique' => __('This unit abbreviation is already in use.'),
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        try {
            $unit = $this->createOrRestoreUnit($data);
        } catch (QueryException $exception) {
            if ($this->isUniqueAbbreviationConflict($exception)) {
                throw ValidationException::withMessages([
                    'abbreviation' => __('This unit abbreviation is already in use.'),
                ]);
            }

            throw $exception;
        }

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
                Rule::unique('product_units', 'abbreviation')
                    ->ignore($productUnit->id)
                    ->whereNull('deleted_at'),
            ],
            'is_active' => ['required', 'boolean'],
        ], [
            'abbreviation.unique' => __('This unit abbreviation is already in use.'),
        ]);

        $data['is_active'] = $request->boolean('is_active');

        try {
            $productUnit->update($data);
        } catch (QueryException $exception) {
            if ($this->isUniqueAbbreviationConflict($exception)) {
                throw ValidationException::withMessages([
                    'abbreviation' => __('This unit abbreviation is already in use.'),
                ]);
            }

            throw $exception;
        }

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

    private function normalizeAbbreviation(mixed $value): string
    {
        return Str::lower(trim((string) $value));
    }

    /**
     * @param  array{name:string, abbreviation:string, is_active:bool}  $data
     */
    private function createOrRestoreUnit(array $data): ProductUnit
    {
        $existing = ProductUnit::withTrashed()
            ->where('abbreviation', $data['abbreviation'])
            ->first();

        if ($existing?->trashed()) {
            $existing->restore();
            $existing->update($data);

            return $existing->fresh();
        }

        return ProductUnit::query()->create($data);
    }

    private function isUniqueAbbreviationConflict(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return $sqlState === '23000' || in_array($driverCode, [1062, 19], true);
    }
}
