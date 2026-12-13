@php
    $photoInputId = $photoInputId ?? 'chalan_photos';
    $existingPhotos = $existingPhotos ?? collect();
@endphp

<div class="shipment-photo-box" data-chalan-photo-box>
    <div class="shipment-photo-head">
        <span class="form-section-icon"><x-icon name="camera" :size="13" /></span>
        <div>
            <h4>{{ __('Chalan photo') }}</h4>
            <p>{{ __('Upload a photo of the paper chalan. Admin checks this photo before stock is added.') }}</p>
        </div>
    </div>

    @if ($existingPhotos->isNotEmpty())
        <div class="shipment-photo-grid">
            @foreach ($existingPhotos as $photo)
                <a href="{{ $photo->imageUrl() }}" target="_blank" rel="noopener" class="shipment-photo-thumb">
                    <img src="{{ $photo->imageUrl() }}" alt="{{ $photo->original_name ?: __('Chalan photo') }}">
                </a>
            @endforeach
        </div>
    @endif

    <label class="file-drop shipment-photo-drop" for="{{ $photoInputId }}">
        <span class="file-drop-icon"><x-icon name="image-plus" :size="14" /></span>
        <span>
            <p class="file-drop-title">{{ __('Upload chalan photo') }}</p>
            <p class="file-drop-sub">{{ __('Up to 6 photos. JPG, PNG, or WEBP. Max 4 MB each.') }}</p>
        </span>
        <input
            id="{{ $photoInputId }}"
            type="file"
            name="chalan_photos[]"
            accept="image/jpeg,image/png,image/webp,image/*"
            multiple
            data-chalan-photos
        >
    </label>
    <div class="shipment-photo-grid" data-chalan-photo-preview hidden></div>
    @error('chalan_photos')
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
    @error('chalan_photos.*')
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>

<script>
    document.querySelectorAll('[data-chalan-photos]').forEach((input) => {
        if (input.dataset.previewBound === '1') {
            return;
        }
        input.dataset.previewBound = '1';
        input.addEventListener('change', () => {
            const preview = input.closest('[data-chalan-photo-box]')?.querySelector('[data-chalan-photo-preview]');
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
