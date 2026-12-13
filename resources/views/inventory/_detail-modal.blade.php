<div class="inventory-detail-modal" data-inventory-detail>
    <p class="text-[11px] font-medium text-ink-muted">{{ $product->packSummary() }}</p>

    <div class="inventory-detail-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Opening') }}</p>
            <x-stock-qty :product="$product" :quantity="$summary['opening']" class="stock-qty-stat" />
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Received + Stock In') }}</p>
            <x-stock-qty :product="$product" :quantity="bcadd($summary['received'], $summary['stock_in'], 3)" class="stock-qty-stat" />
        </div>
        <div class="stat-card stat-card-coral">
            <p>{{ __('Stock Out') }}</p>
            <x-stock-qty :product="$product" :quantity="$summary['stock_out']" class="stock-qty-stat" />
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Closing / On hand') }}</p>
            <x-stock-qty :product="$product" :quantity="$summary['quantity_on_hand']" class="stock-qty-stat" />
        </div>
    </div>

    <div class="inventory-detail-panel">
        <div class="inventory-detail-panel-head">
            <h4>{{ __('Stock calculation') }}</h4>
            <p>{{ __('Closing = Opening + Stock In + Received − Sold − Distributed − Damaged + Adjustments') }}</p>
        </div>

        <dl class="inventory-detail-grid">
            <div>
                <dt>{{ __('Opening Stock') }}</dt>
                <dd>{{ number_format((float) $summary['opening'], 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Stock In') }}</dt>
                <dd>{{ number_format((float) $summary['stock_in'], 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Stock Received') }}</dt>
                <dd>{{ number_format((float) $summary['received'], 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Stock Sold') }}</dt>
                <dd>{{ number_format((float) $summary['sold'], 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Distributed') }}</dt>
                <dd>{{ number_format((float) $summary['distributed'], 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Damaged / Lost') }}</dt>
                <dd>{{ number_format((float) $summary['damaged'], 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Wastage') }}</dt>
                <dd>{{ number_format((float) ($summary['wastage'] ?? 0), 3) }}</dd>
            </div>
            <div>
                <dt>{{ __('Adjustments (net)') }}</dt>
                <dd>{{ number_format((float) $summary['adjustments'], 3) }}</dd>
            </div>
            <div class="is-closing">
                <dt>{{ __('Closing Calculated') }}</dt>
                <dd>{{ number_format((float) $summary['closing_calculated'], 3) }}</dd>
            </div>
        </dl>

        <p class="inventory-detail-match {{ $summary['matches_on_hand'] ? 'is-ok' : 'is-warn' }}">
            {{ $summary['matches_on_hand'] ? __('Ledger closing matches quantity on hand.') : __('Ledger closing does not match on-hand balance — investigate duplicate or missing movements.') }}
        </p>
    </div>

    <div class="inventory-detail-panel inventory-detail-history">
        <div class="inventory-detail-panel-head">
            <h4>{{ __('Recent movements') }}</h4>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Date') }}</x-table.th>
                        <x-table.th>{{ __('Type') }}</x-table.th>
                        <x-table.th>{{ __('Qty') }}</x-table.th>
                        <x-table.th>{{ __('Before → After') }}</x-table.th>
                        <x-table.th>{{ __('Reference') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $txn)
                        <tr>
                            <x-table.td class="text-xs">{{ $txn->occurred_at?->translatedFormat('d M Y, g:i A') }}</x-table.td>
                            <x-table.td><span class="rounded-full bg-surface px-2 py-0.5 text-[10px] font-bold uppercase text-ink-muted">{{ $txn->type->label() }}</span></x-table.td>
                            <x-table.td class="font-bold {{ bccomp((string) $txn->quantity, '0', 3) < 0 ? 'text-accent-coral-ink' : 'text-accent-mint-ink' }}">
                                {{ number_format((float) $txn->quantity, 3) }}
                            </x-table.td>
                            <x-table.td class="text-xs text-ink-muted">{{ number_format((float) $txn->quantity_before, 3) }} → {{ number_format((float) $txn->quantity_after, 3) }}</x-table.td>
                            <x-table.td class="text-xs font-semibold">{{ $txn->reference_number }}</x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No ledger movements yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="inventory-detail-actions">
        <a href="{{ route('inventory.ledger', ['location_id' => $location->id, 'product_id' => $product->id]) }}" class="inventory-detail-btn is-secondary">
            {{ __('Full ledger') }}
        </a>
        <a href="{{ route('inventory.adjustments.create', ['location_id' => $location->id, 'product_id' => $product->id]) }}" class="inventory-detail-btn is-primary">
            {{ __('Adjust') }}
        </a>
    </div>
</div>
