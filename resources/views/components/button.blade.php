@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
])

@php
    $variants = [
        'primary' => 'bg-gradient-to-r from-brand-700 via-brand-600 to-brand-500 text-white hover:from-brand-600 hover:via-brand-500 hover:to-brand-400 shadow-sm shadow-brand-700/25',
        'secondary' => 'bg-white text-ink border border-brand-200 hover:bg-brand-50 hover:border-brand-300 shadow-sm',
        'danger' => 'bg-gradient-to-r from-tcb-600 to-tcb-700 text-white hover:from-tcb-500 hover:to-tcb-600 shadow-sm shadow-tcb-600/20',
        'ghost' => 'bg-transparent text-ink-muted hover:bg-brand-50 hover:text-brand-700',
    ];

    $sizes = [
        'sm' => 'px-2.5 py-1 text-[12px] leading-tight min-h-8',
        'md' => 'px-3 py-1.5 text-[13px] leading-tight min-h-9',
        'lg' => 'px-4 py-2 text-[14px] leading-tight',
    ];

    $classes = trim(
        'inline-flex items-center justify-center gap-1.5 rounded-full font-semibold transition ui-focus disabled:pointer-events-none disabled:opacity-50 '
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
