<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use App\Support\LocationAccess;
use App\Support\QuantityMeasure;
use Illuminate\Foundation\Http\FormRequest;

class StoreOpeningStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->map(function ($item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $entryQty = $item['entry_qty'] ?? null;
            $portionQty = $item['entry_portion_qty'] ?? null;
            $hasPackEntry = filled($entryQty) || filled($portionQty);

            if ($productId && $hasPackEntry) {
                $product = Product::query()->with('unit')->find($productId);
                $measure = (string) ($item['entry_unit'] ?? QuantityMeasure::receiveMeasureKey());

                if (QuantityMeasure::isWholeCountMeasure($measure) && filled($entryQty)) {
                    $entryQty = (int) round((float) $entryQty);
                    $item['entry_qty'] = $entryQty;
                }

                $item['quantity'] = QuantityMeasure::toBaseQuantityWithPortion(
                    $entryQty ?? 0,
                    $measure,
                    $portionQty,
                    $product,
                );
            }

            return $item;
        })->all();

        if ($items !== []) {
            $this->merge(['items' => $items]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'adjustment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.entry_unit' => ['nullable', 'string', 'max:30'],
            'items.*.entry_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.entry_portion_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'items.*.expires_on' => ['nullable', 'date'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('location_id')) {
                LocationAccess::assertCanAccessOrFailValidation($this->user(), $this->input('location_id'));
            }

            $items = collect($this->input('items', []));
            $productIds = $items->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
            $tracking = Product::query()
                ->whereIn('id', $productIds)
                ->pluck('tracks_expiry', 'id');

            foreach ($items as $index => $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                if (! $productId || ! ($tracking[$productId] ?? false)) {
                    continue;
                }

                if (! filled($item['expires_on'] ?? null)) {
                    $validator->errors()->add(
                        "items.$index.expires_on",
                        __('Expiry date is required for products that track expiry.')
                    );
                }
            }
        });
    }
}
