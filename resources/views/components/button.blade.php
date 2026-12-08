@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
])

@php
    $variants = [
        'primary' => 'bg-brand-700 text-white hover:bg-brand-600 shadow-sm shadow-brand-900/15 border border-brand-800/20',
        'secondary' => 'bg-white text-ink border border-[#d5ddd8] hover:bg-[#f7faf8] hover:border-brand-300 shadow-sm',
        'danger' => 'bg-tcb-600 text-white hover:bg-tcb-500 shadow-sm shadow-tcb-700/15 border border-tcb-700/20',
        'ghost' => 'bg-transparent text-ink-muted hover:bg-[#eef3f0] hover:text-brand-800',
    ];

    $sizes = [
        'sm' => 'px-2.5 py-1 text-[12px] leading-tight min-h-8',
        'md' => 'px-3 py-1.5 text-[13px] leading-tight min-h-9',
        'lg' => 'px-4 py-2 text-[14px] leading-tight',
    ];

    $classes = trim(
        'inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold tracking-tight transition ui-focus disabled:pointer-events-none disabled:opacity-50 '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md'])
    );
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
