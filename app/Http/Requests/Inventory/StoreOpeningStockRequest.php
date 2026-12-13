<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreOpeningStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
