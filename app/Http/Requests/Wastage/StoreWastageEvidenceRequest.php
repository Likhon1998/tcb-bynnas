<?php

namespace App\Http\Requests\Wastage;

use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreWastageEvidenceRequest extends FormRequest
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
            'evidence_note' => ['nullable', 'string', 'max:2000'],
            'evidence_photos' => ['nullable', 'array', 'max:6'],
            'evidence_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    protected function prepareForValidation(): void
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $wastage = $this->route('wastage');

            if ($wastage) {
                LocationAccess::assertCanAccessOrFailValidation($this->user(), $wastage->location_id);

                $incoming = collect($this->file('evidence_photos', []))->filter()->count();
                if ($wastage->evidences()->count() + $incoming > 6) {
                    $validator->errors()->add('evidence_photos', __('A wastage record can keep up to 6 evidence photos.'));
                }
            }

            $hasPhotos = collect($this->file('evidence_photos', []))->filter()->isNotEmpty();
            $hasNote = filled($this->input('evidence_note'));

            if (! $hasPhotos && ! $hasNote) {
                $validator->errors()->add('evidence_photos', __('Add a photo or an evidence note.'));
            }
        });
    }
}
