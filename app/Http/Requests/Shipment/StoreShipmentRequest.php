<?php

namespace App\Http\Requests\Shipment;

use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('shipments.manage');
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('location_id') && ! LocationAccess::canAccess($this->user(), (int) $this->input('location_id'))) {
                $validator->errors()->add('location_id', 'You cannot use a location you are not assigned to.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'shipment_date' => ['required', 'date'],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'responsible_person' => ['nullable', 'string', 'max:255'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.expected_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],

            'workers' => ['nullable', 'array'],
            'workers.*.worker_id' => ['nullable', 'distinct', 'exists:workers,id'],
            'workers.*.role' => ['nullable', 'string', 'max:100'],
            'workers.*.wage_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product to the shipment.',
            'items.*.product_id.distinct' => 'Each product may only appear once on a shipment.',
            'workers.*.worker_id.distinct' => 'Each worker may only appear once on a shipment.',
        ];
    }

    /**
     * @return array{header: array<string, mixed>, items: array<int, array<string, mixed>>, workers: array<int, array<string, mixed>>}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'header' => collect($validated)->except(['items', 'workers'])->all(),
            'items' => array_values($validated['items'] ?? []),
            'workers' => array_values(array_filter(
                $validated['workers'] ?? [],
                fn (array $row) => ! empty($row['worker_id'])
            )),
        ];
    }
}
