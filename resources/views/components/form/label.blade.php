@props([
    'value' => null,
    'required' => false,
])

<label {{ $attributes->merge(['class' => 'ui-label']) }}>
    {{ $value ?? $slot }}
    @if ($required)
        <span class="text-red-500">*</span>
    @endif
</label>
