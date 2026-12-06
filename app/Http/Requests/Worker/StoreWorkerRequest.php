<?php

namespace App\Http\Requests\Worker;

use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreWorkerRequest extends FormRequest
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
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'location_id' => ['required', 'exists:locations,id'],
            'position' => ['nullable', 'string', 'max:100'],
            'daily_wage' => ['nullable', 'numeric', 'min:0'],
            'joined_at' => ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    protected function passedValidation(): void
    {
        LocationAccess::assertCanAccessOrFailValidation($this->user(), $this->input('location_id'));
    }
}
