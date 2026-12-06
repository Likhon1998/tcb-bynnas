<?php

namespace App\Http\Requests\Vehicle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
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
            'plate_number' => [
                'required',
                'string',
                'max:64',
                Rule::unique('vehicles', 'plate_number')->ignore($this->route('vehicle')),
            ],
            'type' => ['required', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'default_driver_id' => ['nullable', 'exists:drivers,id'],
            'capacity' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plate_number' => strtoupper(trim((string) $this->input('plate_number'))),
            'is_active' => $this->boolean('is_active'),
            'default_driver_id' => $this->filled('default_driver_id') ? $this->input('default_driver_id') : null,
        ]);
    }
}
