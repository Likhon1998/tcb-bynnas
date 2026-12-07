@props([
    'locations',
    'value' => null,
    'label' => null,
    'required' => true,
    'locked' => false,
    'help' => null,
])

@php
    $label = $label ?? __('Location');
    $selectedId = old('location_id', $value);
    $isLocked = $locked || (! auth()->user()?->isSuperAdmin() && $locations->count() <= 1);
    $selectedLocation = $locations->firstWhere('id', (int) $selectedId) ?? $locations->first();
    if ($isLocked && ! $selectedId && $selectedLocation) {
        $selectedId = $selectedLocation->id;
    }
@endphp

<div>
    <label class="ui-label">
        {{ $label }}
        @if ($required)
            <span class="text-red-500">*</span>
        @endif
    </label>

    @if ($isLocked)
        <input type="hidden" name="location_id" value="{{ $selectedId }}">
        <input
            type="text"
            class="ui-input bg-white"
            value="{{ $selectedLocation?->name ?? '—' }}"
            readonly
            tabindex="-1"
        >
        <p class="mt-1 text-[11px] font-medium text-ink-muted">
            {{ $help ?? __('Your account is locked to this location. Only admin can change it.') }}
        </p>
    @else
        <select
            name="location_id"
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'ui-input'.($errors->has('location_id') ? ' border-red-400 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
        >
            <option value="">{{ __('Select location') }}</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) $selectedId === (string) $location->id)>
                    {{ $location->name }}
                </option>
            @endforeach
        </select>
    @endif

    @error('location_id')
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
