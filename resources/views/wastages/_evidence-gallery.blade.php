@php
    $compact = $compact ?? false;
@endphp

<div class="wastage-evidence-gallery {{ $compact ? 'is-compact' : '' }}">
    @if (filled($wastage->evidence_note))
        <div class="wastage-evidence-note">
            <p class="wastage-evidence-label">{{ __('Evidence note') }}</p>
            <p>{{ $wastage->evidence_note }}</p>
        </div>
    @endif

    @if ($wastage->evidences->isNotEmpty())
        <div class="wastage-evidence-photos">
            @foreach ($wastage->evidences as $evidence)
                <a href="{{ $evidence->imageUrl() }}" target="_blank" rel="noopener" class="wastage-evidence-photo">
                    <img src="{{ $evidence->imageUrl() }}" alt="{{ $evidence->original_name ?: __('Wastage evidence') }}">
                </a>
            @endforeach
        </div>
    @elseif (! filled($wastage->evidence_note))
        <p class="wastage-evidence-empty">{{ __('No evidence added yet.') }}</p>
    @endif
</div>
