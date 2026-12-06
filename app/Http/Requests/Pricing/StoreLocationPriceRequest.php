<?php

namespace App\Http\Requests\Pricing;

use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLocationPriceRequest extends FormRequest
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
            'product_id' => [
                'required',
                'exists:products,id',
                Rule::unique('location_product_prices', 'product_id')
                    ->where(fn ($query) => $query->where('location_id', $this->input('location_id'))),
            ],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.unique' => 'A price already exists for this product at the selected location. Update it instead.',
        ];
    }

    protected function passedValidation(): void
    {
        LocationAccess::assertCanAccessOrFailValidation($this->user(), $this->input('location_id'));
    }
}
