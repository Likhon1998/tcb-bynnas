<?php

namespace App\Http\Requests\Inventory;

use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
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
            'mode' => ['required', Rule::in(['adjustment', 'damage'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'allow_negative' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.direction' => ['required_if:mode,adjustment', Rule::in(['in', 'out'])],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('location_id')) {
                LocationAccess::assertCanAccessOrFailValidation($this->user(), $this->input('location_id'));
            }
        });
    }
}
