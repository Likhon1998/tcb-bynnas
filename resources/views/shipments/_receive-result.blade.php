@php
    $hasQty = isset($entryQty) && $entryQty !== '' && $entryQty !== null && (float) $entryQty > 0 && isset($selectedProduct) && $selectedProduct;
    $packs = $hasQty ? (float) $entryQty : null;
    $piecesPerPack = $hasQty ? max(1, (int) $selectedProduct->pieces_per_carton) : 1;
    $packFactor = $hasQty
        ? $piecesPerPack * max(0.001, (float) $selectedProduct->base_qty_per_piece)
        : 0;
    $showPieces = $hasQty && $piecesPerPack > 1;
@endphp

<div class="receive-result" data-receive-result>
    <div class="receive-result-metrics">
        <div class="receive-metric" data-receive-metric="pack">
            <span class="receive-metric-value" data-receive-pack-qty>{{ $hasQty ? number_format($packs) : '—' }}</span>
            <span class="receive-metric-label" data-receive-pack-label>{{ $hasQty ? $selectedProduct->packName() : __('Pack') }}</span>
        </div>
        <div class="receive-metric {{ $showPieces ? '' : 'is-hidden' }}" data-receive-metric="piece">
            <span class="receive-metric-value" data-receive-piece-qty>{{ $showPieces ? number_format($packs * $piecesPerPack) : '—' }}</span>
            <span class="receive-metric-label" data-receive-piece-label>{{ $hasQty ? $selectedProduct->pieceName() : __('Bottle') }}</span>
        </div>
        <div class="receive-metric is-base" data-receive-metric="base">
            <span class="receive-metric-value" data-receive-base-display>{{ $hasQty ? number_format($packs * $packFactor, 3) : '—' }}</span>
            <span class="receive-metric-label" data-receive-unit-label>{{ $hasQty ? ($selectedProduct->unit?->abbreviation ?: __('Base')) : __('Base') }}</span>
        </div>
    </div>
    <p class="receive-result-equation" data-receive-result-breakdown>
        @if ($hasQty)
            {{ number_format($packs) }} {{ $selectedProduct->packName() }}
            × {{ number_format($packFactor, 3) }} {{ $selectedProduct->unit?->abbreviation }}
        @endif
    </p>
</div>
