<?php

namespace App\Http\Requests\Sale;

use Illuminate\Foundation\Http\FormRequest;

class RejectSaleRequest extends FormRequest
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
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => __('Write why this sale is being sent back.'),
        ];
    }
}
