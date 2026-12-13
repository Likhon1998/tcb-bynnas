@props([
    'name' => 'vehicle_id',
    'label' => __('Vehicle'),
    'value' => null,
    'required' => false,
    'placeholder' => __('Select vehicle'),
    'vehicles' => null,
    'includeInactive' => false,
    'suggestDefaultDriver' => true,
])

@php
    $formVehicleSeq = (int) ($GLOBALS['tcbFormFieldSeq'] ?? 0) + 1;
    $GLOBALS['tcbFormFieldSeq'] = $formVehicleSeq;
    $id = $attributes->get('id') ?: ($name.'-'.$formVehicleSeq);
    $vehicles = $vehicles ?? (
        $includeInactive
            ? \App\Models\Vehicle::query()->with('defaultDriver')->orderBy('plate_number')->get()
            : \App\Models\Vehicle::query()->active()->with('defaultDriver')->orderBy('plate_number')->get()
    );
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="ui-label">
            {{ $label }}
            @if ($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        data-vehicle-select
        @if ($suggestDefaultDriver) data-suggest-default-driver="1" @endif
        @if ($required) required @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'ui-input'.($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($vehicles as $vehicle)
            <option
                value="{{ $vehicle->id }}"
                @selected((string) old($name, $value) === (string) $vehicle->id)
                data-default-driver-id="{{ $vehicle->default_driver_id }}"
                data-type="{{ $vehicle->type }}"
            >
                {{ $vehicle->displayName() }}
                @if ($vehicle->type) · {{ $vehicle->type }} @endif
                @unless ($vehicle->is_active) ({{ __('Inactive') }}) @endunless
            </option>
        @endforeach
    </select>

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror

    <p class="mt-1.5 text-[11px] font-medium text-ink-soft">
        {{ __('Selecting a vehicle may suggest its default driver, but you can choose any driver for the shipment.') }}
    </p>
</div>
