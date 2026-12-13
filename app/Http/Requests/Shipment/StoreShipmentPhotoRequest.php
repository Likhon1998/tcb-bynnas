<?php

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('shipments.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'chalan_photos' => ['required', 'array', 'min:1', 'max:6'],
            'chalan_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $files = $this->file('chalan_photos');

        if ($files === null) {
            return;
        }

        if (! is_array($files)) {
            $files = [$files];
        }

        $this->files->set('chalan_photos', array_values(array_filter(
            $files,
            fn ($file) => $file instanceof \Illuminate\Http\UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE
        )));
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $shipment = $this->route('shipment');

            if (! $shipment) {
                return;
            }

            $incoming = collect($this->file('chalan_photos', []))->filter()->count();

            if ($shipment->photos()->count() + $incoming > 6) {
                $validator->errors()->add('chalan_photos', __('A chalan can keep up to 6 photos.'));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'chalan_photos.required' => __('Add a chalan photo.'),
            'chalan_photos.min' => __('Add a chalan photo.'),
        ];
    }
}
