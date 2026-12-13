<?php

namespace App\Http\Requests\Expense;

use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreDailyExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('expenses.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'expense_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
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

    /**
     * @return array{location_id:int, expense_date:string, items: list<array{title:string, amount:float|int|string, notes?:string|null}>}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'location_id' => (int) $validated['location_id'],
            'expense_date' => $validated['expense_date'],
            'items' => array_values($validated['items']),
        ];
    }
}
