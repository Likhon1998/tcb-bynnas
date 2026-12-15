@php
    $packs = isset($entryQty) && $entryQty !== '' && $entryQty !== null ? (float) $entryQty : 0;
    $portion = isset($entryPortion) && $entryPortion !== '' && $entryPortion !== null ? (float) $entryPortion : 0;
    $hasProduct = isset($selectedProduct) && $selectedProduct;
    $hasQty = $hasProduct && ($packs > 0 || $portion > 0);
    $piecesPerPack = $hasProduct ? max(1, (int) $selectedProduct->pieces_per_carton) : 1;
    $packFactor = $hasProduct
        ? $piecesPerPack * max(0.001, (float) $selectedProduct->base_qty_per_piece)
        : 0;
    $baseTotal = ($packs * $packFactor) + $portion;
    $showPieces = $hasQty && $piecesPerPack > 1 && $packs > 0;
    $unitAbbr = $hasProduct ? ($selectedProduct->unit?->abbreviation ?: __('Base')) : __('Base');
@endphp

<div class="receive-result" data-receive-result>
    <div class="receive-result-metrics">
        <div class="receive-metric" data-receive-metric="pack">
            <span class="receive-metric-value" data-receive-pack-qty>{{ $hasQty && $packs > 0 ? number_format($packs) : '—' }}</span>
            <span class="receive-metric-label" data-receive-pack-label>{{ $hasQty ? $selectedProduct->packName() : __('Pack') }}</span>
        </div>
        <div class="receive-metric {{ $showPieces ? '' : 'is-hidden' }}" data-receive-metric="piece">
            <span class="receive-metric-value" data-receive-piece-qty>{{ $showPieces ? number_format($packs * $piecesPerPack) : '—' }}</span>
            <span class="receive-metric-label" data-receive-piece-label>{{ $hasQty ? $selectedProduct->pieceName() : __('Piece') }}</span>
        </div>
        <div class="receive-metric is-base" data-receive-metric="base">
            <span class="receive-metric-value" data-receive-base-display>{{ $hasQty ? \App\Support\QuantityMeasure::formatPlain($baseTotal) : '—' }}</span>
            <span class="receive-metric-label" data-receive-unit-label>{{ $hasQty ? $unitAbbr : __('Base') }}</span>
        </div>
    </div>
    <p class="receive-result-equation" data-receive-result-breakdown>
        @if ($hasQty)
            @if ($packs > 0)
                {{ number_format($packs) }} {{ $selectedProduct->packName() }}
            @endif
            @if ($portion > 0)
                @if ($packs > 0) + @endif
                {{ \App\Support\QuantityMeasure::formatPlain($portion) }} {{ $unitAbbr }}
            @endif
            → {{ \App\Support\QuantityMeasure::formatPlain($baseTotal) }} {{ $unitAbbr }}
        @endif
    </p>
</div>
