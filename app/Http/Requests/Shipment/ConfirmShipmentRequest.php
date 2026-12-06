<?php

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmShipmentRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:shipment_items,id'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<int, array{id:int, received_quantity:float|int|string}>
     */
    public function itemOverrides(): array
    {
        return array_values($this->validated('items'));
    }
}
