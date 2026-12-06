<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:64',
                'alpha_dash',
                Rule::unique('products', 'sku')->ignore($this->route('product')),
            ],
            'product_category_id' => ['required', 'exists:product_categories,id'],
            'product_unit_id' => ['required', 'exists:product_units,id'],
            'product_brand_id' => ['nullable', 'exists:product_brands,id'],
            'pieces_per_carton' => ['required', 'integer', 'min:1', 'max:9999'],
            'base_qty_per_piece' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'default_cost' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
            'default_cost' => $this->input('default_cost', 0) ?: 0,
            'reorder_level' => $this->input('reorder_level', 0) ?: 0,
            'product_brand_id' => $this->filled('product_brand_id') ? $this->input('product_brand_id') : null,
            'pieces_per_carton' => $this->input('pieces_per_carton', 1) ?: 1,
            'base_qty_per_piece' => $this->input('base_qty_per_piece', 1) ?: 1,
        ]);
    }
}
