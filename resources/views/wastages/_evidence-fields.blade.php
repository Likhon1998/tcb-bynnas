@php
    $photoInputId = $photoInputId ?? 'evidence_photos';
    $noteValue = $noteValue ?? old('evidence_note');
    $evidenceTitle = $evidenceTitle ?? __('Wastage evidence');
    $evidenceHint = $evidenceHint ?? __('Upload photos of the wastage, or write an evidence note. Either one is enough.');
@endphp

<section class="wastage-evidence-box">
    <div class="wastage-evidence-head">
        <span class="form-section-icon"><x-icon name="camera" :size="13" /></span>
        <div>
            <h2 class="form-section-title">{{ $evidenceTitle }}</h2>
            <p class="wastage-evidence-hint">{{ $evidenceHint }}</p>
        </div>
    </div>

    <label class="file-drop wastage-evidence-drop" for="{{ $photoInputId }}">
        <span class="file-drop-icon"><x-icon name="image-plus" :size="14" /></span>
        <span>
            <p class="file-drop-title">{{ __('Upload evidence photos') }}</p>
            <p class="file-drop-sub">{{ __('Up to 6 photos. JPG, PNG, or WEBP. Max 4 MB each.') }}</p>
        </span>
        <input
            id="{{ $photoInputId }}"
            type="file"
            name="evidence_photos[]"
            accept="image/jpeg,image/png,image/webp,image/*"
            multiple
            data-evidence-photos
        >
    </label>
    <div class="wastage-evidence-preview" data-evidence-preview hidden></div>
    @error('evidence_photos')
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
    @error('evidence_photos.*')
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror

    <x-form.textarea
        name="evidence_note"
        :label="__('Evidence note')"
        :value="$noteValue"
        rows="2"
        :placeholder="__('Describe what happened if a photo is not available')"
    />
</section>

<script>
    document.querySelectorAll('[data-evidence-photos]').forEach((input) => {
        if (input.dataset.previewBound === '1') {
            return;
        }
        input.dataset.previewBound = '1';
        input.addEventListener('change', () => {
            const preview = input.closest('.wastage-evidence-box')?.querySelector('[data-evidence-preview]');
            if (!preview) {
                return;
            }
            preview.innerHTML = '';
            const files = Array.from(input.files || []).slice(0, 6);
            preview.hidden = files.length === 0;
            files.forEach((file) => {
                if (!file.type.startsWith('image/')) {
                    return;
                }
                const img = document.createElement('img');
                img.alt = file.name;
                img.src = URL.createObjectURL(file);
                preview.appendChild(img);
            });
        });
    });
</script>
