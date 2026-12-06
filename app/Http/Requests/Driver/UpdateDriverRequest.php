<?php

namespace App\Http\Requests\Driver;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDriverRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'license_number' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('drivers', 'license_number')->ignore($this->route('driver')),
            ],
            'nid_number' => ['nullable', 'string', 'max:64'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'license_number' => filled($this->input('license_number'))
                ? strtoupper(trim((string) $this->input('license_number')))
                : null,
        ]);
    }
}
