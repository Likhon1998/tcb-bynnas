@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
])

@php
    $formInputSeq = (int) ($GLOBALS['tcbFormFieldSeq'] ?? 0) + 1;
    $GLOBALS['tcbFormFieldSeq'] = $formInputSeq;
    $id = $attributes->get('id') ?: ($name.'-'.$formInputSeq);
    $inputClass = 'ui-input'.($errors->has($name) ? ' border-red-400 focus:border-red-500 focus:ring-red-500/20' : '');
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

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if ($required) required @endif
        {{ $attributes->except('id')->merge(['class' => $inputClass]) }}
    >

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
