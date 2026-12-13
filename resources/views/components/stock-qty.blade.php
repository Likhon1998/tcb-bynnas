@props([
    'product' => null,
    'quantity' => 0,
    'emphasize' => false,
])

@php
    $qty = (float) $quantity;
    $formatted = $product?->formatStockBreakdown($qty)
        ?: number_format($qty, 3).' '.($product?->unit?->abbreviation ?: '');
@endphp

<div {{ $attributes->class(['stock-qty']) }}>
    <p @class([
        'stock-qty-main',
        'font-extrabold text-ink' => ! $emphasize,
        'font-extrabold text-accent-coral-ink' => $emphasize,
    ])>
        {{ $formatted }}
    </p>
</div>
