@props([
    'product' => null,
    'quantity' => 0,
    'emphasize' => false,
    'compact' => false,
])

@php
    $qty = (float) $quantity;
    $display = $product
        ? $product->stockDisplay($qty)
        : [
            'primary' => number_format($qty, 3),
            'secondary' => null,
            'is_empty' => $qty <= 0,
        ];
@endphp

<div {{ $attributes->class(['stock-qty', 'is-empty' => $display['is_empty'], 'is-compact' => $compact]) }}>
    <p @class([
        'stock-qty-main',
        'font-extrabold text-ink' => ! $emphasize && ! $display['is_empty'],
        'font-extrabold text-accent-coral-ink' => $emphasize,
        'font-bold text-ink-soft' => $display['is_empty'] && ! $emphasize,
    ])>
        {{ $display['primary'] }}
    </p>
    @if ($display['secondary'] && ! $compact)
        <p class="stock-qty-sub">
            <span>{{ $display['secondary'] }}</span>
        </p>
    @endif
</div>
