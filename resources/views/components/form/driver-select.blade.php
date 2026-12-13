@props([
    'name' => 'driver_id',
    'label' => __('Driver'),
    'value' => null,
    'required' => false,
    'placeholder' => __('Select driver'),
    'drivers' => null,
    'includeInactive' => false,
    'hint' => __('Shipment driver is stored independently from any vehicle default.'),
])

@php
    $formDriverSeq = (int) ($GLOBALS['tcbFormFieldSeq'] ?? 0) + 1;
    $GLOBALS['tcbFormFieldSeq'] = $formDriverSeq;
    $id = $attributes->get('id') ?: ($name.'-'.$formDriverSeq);
    $drivers = $drivers ?? (
        $includeInactive
            ? \App\Models\Driver::query()->orderBy('name')->get()
            : \App\Models\Driver::query()->active()->orderBy('name')->get()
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
        data-driver-select
        @if ($required) required @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'ui-input'.($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($drivers as $driver)
            <option
                value="{{ $driver->id }}"
                @selected((string) old($name, $value) === (string) $driver->id)
                data-phone="{{ $driver->phone }}"
            >
                {{ $driver->name }}@if ($driver->phone) — {{ $driver->phone }}@endif
                @unless ($driver->is_active) ({{ __('Inactive') }}) @endunless
            </option>
        @endforeach
    </select>

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror

    @if ($hint)
        <p class="mt-1.5 text-[11px] font-medium text-ink-soft">{{ $hint }}</p>
    @endif
</div>
