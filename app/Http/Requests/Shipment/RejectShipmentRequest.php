<?php

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;

class RejectShipmentRequest extends FormRequest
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
            'rejection_reason.required' => __('Write why this chalan is being sent back.'),
        ];
    }
}
