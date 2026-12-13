<div class="shipment-photo-grid">
    @forelse ($shipment->photos as $photo)
        <a href="{{ $photo->imageUrl() }}" target="_blank" rel="noopener" class="shipment-photo-thumb">
            <img src="{{ $photo->imageUrl() }}" alt="{{ $photo->original_name ?: __('Chalan photo') }}">
        </a>
    @empty
        <p class="shipment-photo-empty">{{ __('No chalan photo uploaded yet.') }}</p>
    @endforelse
</div>
