<?php

namespace App\Http\Requests\Wastage;

use App\Enums\WastageReason;
use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWastageRequest extends FormRequest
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
            'location_id' => ['required', 'exists:locations,id'],
            'wastage_date' => ['required', 'date'],
            'reason' => ['required', Rule::enum(WastageReason::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'evidence_note' => ['nullable', 'string', 'max:2000'],
            'evidence_photos' => ['nullable', 'array', 'max:6'],
            'evidence_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'allow_negative' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEvidencePhotos();
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('location_id')) {
                LocationAccess::assertCanAccessOrFailValidation($this->user(), $this->input('location_id'));
            }
        });
    }

    protected function normalizeEvidencePhotos(): void
    {
        $files = $this->file('evidence_photos');

        if ($files === null) {
            return;
        }

        if (! is_array($files)) {
            $files = [$files];
        }

        $files = array_values(array_filter(
            $files,
            fn ($file) => $file instanceof \Illuminate\Http\UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE
        ));

        $this->files->set('evidence_photos', $files);
    }
}
