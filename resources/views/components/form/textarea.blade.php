@props([
    'name',
    'label' => null,
    'value' => null,
    'required' => false,
    'rows' => 4,
])

@php
    $formTextareaSeq = (int) ($GLOBALS['tcbFormFieldSeq'] ?? 0) + 1;
    $GLOBALS['tcbFormFieldSeq'] = $formTextareaSeq;
    $id = $attributes->get('id') ?: ($name.'-'.$formTextareaSeq);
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

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'ui-input' . ($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-500/20' : '')]) }}
    >{{ old($name, $value) }}</textarea>

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
