<?php

namespace App\Http\Requests\Shipment;

use App\Support\LocationAccess;
use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('shipments.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'driver_phone' => MobileNumber::normalize($this->input('driver_phone')),
        ]);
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
            'driver_name' => ['nullable', 'string', 'max:255'],
            'driver_phone' => MobileNumber::rules(),
            'vehicle_registration' => ['nullable', 'string', 'max:64'],
            'vehicle_type' => ['nullable', 'string', 'max:64'],
            'responsible_person' => ['nullable', 'string', 'max:1000'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.expected_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.received_quantity' => ['required', 'numeric', 'min:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],

            'workers' => ['nullable', 'array'],
            'workers.*.worker_name' => ['nullable', 'string', 'max:255'],
            'workers.*.role' => ['nullable', 'string', 'max:100'],

            'expenses' => ['nullable', 'array'],
            'expenses.*.title' => ['nullable', 'string', 'max:255'],
            'expenses.*.amount' => ['nullable', 'numeric', 'min:0'],
            'expenses.*.notes' => ['nullable', 'string', 'max:500'],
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
            'driver_phone.regex' => MobileNumber::message(),
        ];
    }

    /**
     * @return array{header: array<string, mixed>, items: array<int, array<string, mixed>>, workers: array<int, array<string, mixed>>, expenses: array<int, array<string, mixed>>}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'header' => collect($validated)->except(['items', 'workers', 'expenses'])->all(),
            'items' => array_values($validated['items'] ?? []),
            'workers' => array_values(array_filter(
                $validated['workers'] ?? [],
                fn (array $row) => filled($row['worker_name'] ?? null)
            )),
            'expenses' => array_values(array_filter(
                $validated['expenses'] ?? [],
                fn (array $row) => filled($row['title'] ?? null)
            )),
        ];
    }
}
