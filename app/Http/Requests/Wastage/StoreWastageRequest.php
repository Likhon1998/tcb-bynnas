<?php

namespace App\Http\Requests\Wastage;

use App\Enums\WastageReason;
use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWastageRequest extends FormRequest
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
            'wastage_date' => ['required', 'date'],
            'reason' => ['required', Rule::enum(WastageReason::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'allow_negative' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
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
