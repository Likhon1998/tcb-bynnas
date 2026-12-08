@props([
    'product' => null,
    'quantity' => 0,
    'emphasize' => false,
])

@php
    $qty = (float) $quantity;
    $breakdown = $product?->stockBreakdown($qty);
    $formatted = $product?->formatStockBreakdown($qty)
        ?: number_format($qty, 3).' '.($product?->unit?->abbreviation ?: '');
    $showsPack = (bool) ($breakdown['has_pack'] ?? false);
    $showsPiece = (bool) ($breakdown['has_piece'] ?? false);
@endphp

<div {{ $attributes->class(['stock-qty']) }}>
    <p @class([
        'stock-qty-main',
        'font-extrabold text-ink' => ! $emphasize,
        'font-extrabold text-accent-coral-ink' => $emphasize,
    ])>
        {{ $formatted }}
    </p>
    @if ($showsPack || $showsPiece)
        <p class="stock-qty-sub">
            @if ($showsPack)
                <span>{{ number_format((int) $breakdown['packs']) }} {{ $breakdown['pack_name'] }}</span>
            @endif
            @if ($showsPiece)
                <span>{{ number_format((int) $breakdown['pieces']) }} {{ $breakdown['piece_name'] }}</span>
            @endif
            <span>{{ number_format((float) $breakdown['base'], 3) }} {{ $breakdown['unit'] }}</span>
        </p>
    @endif
</div>
