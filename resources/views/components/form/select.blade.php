@props([
    'name',
    'label' => null,
    'required' => false,
])

@php
    $formSelectSeq = (int) ($GLOBALS['tcbFormFieldSeq'] ?? 0) + 1;
    $GLOBALS['tcbFormFieldSeq'] = $formSelectSeq;
    $id = $attributes->get('id') ?: ($name.'-'.$formSelectSeq);
@endphp

<div>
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
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'ui-input' . ($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
    >
        {{ $slot }}
    </select>

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
