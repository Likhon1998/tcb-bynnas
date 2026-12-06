@props([
    'name',
    'size' => 18,
])

<i data-lucide="{{ $name }}" {{ $attributes->merge(['class' => 'shrink-0']) }} width="{{ $size }}" height="{{ $size }}"></i>
