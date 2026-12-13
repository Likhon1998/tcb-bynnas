<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canApproveChalan();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'checked_against_chalan' => ['accepted'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:shipment_items,id'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $shipment = $this->route('shipment');

            if (! $shipment instanceof Shipment) {
                return;
            }

            $submittedIds = collect($this->input('items', []))
                ->pluck('id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            $ownedIds = $shipment->items()->pluck('id')->map(fn ($id) => (int) $id);

            if ($submittedIds->diff($ownedIds)->isNotEmpty() || $ownedIds->diff($submittedIds)->isNotEmpty()) {
                $validator->errors()->add('items', __('Review every product on this chalan.'));
            }

            if ($shipment->photos()->count() === 0) {
                $validator->errors()->add('chalan_photos', __('Add the chalan photo before approving this shipment.'));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'checked_against_chalan.accepted' => __('Confirm that you checked this chalan with the photo and live product stock.'),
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
