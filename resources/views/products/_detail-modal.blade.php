<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Brand') }}</p>
            <p>{{ $product->brand?->name ?: '—' }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Base unit') }}</p>
            <p>{{ $product->unit?->abbreviation ?: '—' }}</p>
        </div>
        <div class="stat-card stat-card-coral">
            <p>{{ __('Selling price') }}</p>
            <p>{{ $product->catalogSellPriceDisplay() }}</p>
            @if ($product->resolvedPrimarySellPrice() !== null)
                <p class="text-xs font-medium opacity-80">{{ __('Per 1 :pack', ['pack' => $product->primarySellUnitLabel()]) }}</p>
            @endif
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Total stock') }}</p>
            <p>{{ number_format((float) $totalStock, 3) }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $product->name }}</h4>
            <p>
                {{ $product->sku }}
                @if ($product->is_active)
                    · <span class="text-accent-mint-ink">{{ __('Active') }}</span>
                @else
                    · <span class="text-accent-coral-ink">{{ __('Inactive') }}</span>
                @endif
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Category') }}</dt>
                <dd>{{ $product->category?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Pack') }}</dt>
                <dd>{{ $product->packSummary() }}</dd>
            </div>
            <div>
                <dt>{{ __('Description') }}</dt>
                <dd>{{ \Illuminate\Support\Str::limit($product->description ?: '—', 120) }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Stock by location') }}</h4>
            <p>{{ __('Independent inventory per location') }}</p>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('On hand') }}</x-table.th>
                        <x-table.th>{{ __('Local sell') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventories as $row)
                        <tr>
                            <x-table.td class="font-bold">{{ $row['location']->name }}</x-table.td>
                            <x-table.td class="font-extrabold">{{ number_format((float) $row['quantity_on_hand'], 3) }}</x-table.td>
                            <x-table.td>{{ $row['selling_price'] !== null ? number_format((float) $row['selling_price'], 2) : '—' }}</x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-ink-muted">{{ __('No locations.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        @if (auth()->user()?->hasPermission('products.manage'))
            <a class="detail-preview-btn is-secondary" href="{{ route('products.edit', $product) }}">{{ __('Edit') }}</a>
        @endif
        <a class="detail-preview-btn is-primary" href="{{ route('products.show', $product) }}">{{ __('Open full page') }}</a>
    </div>
</div>