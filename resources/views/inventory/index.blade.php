<x-layouts.app :title="__('Inventory')" :subtitle="__('Location-wise stock across independent business sites')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Stock & Logistics') }}</p>
                <h1>{{ __('Inventory') }}</h1>
                <p>{{ __('See current stock by location. Opening stock, sales, wastage and adjustments all update this list.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('inventory.ledger') }}" variant="secondary" size="sm">{{ __('Ledger') }}</x-button>
                <x-button href="{{ route('inventory.low-stock') }}" variant="secondary" size="sm">{{ __('Low stock') }}</x-button>
                <x-button href="{{ route('inventory.expiry') }}" variant="secondary" size="sm">{{ __('Expiry') }}</x-button>
                <x-button href="{{ route('inventory.opening.create') }}" variant="secondary" size="sm">{{ __('Opening stock') }}</x-button>
                <x-button href="{{ route('wastages.create') }}" variant="secondary" size="sm">
                    <x-icon name="trash-2" :size="14" /> {{ __('Wastage') }}
                </x-button>
                <x-button href="{{ route('inventory.adjustments.create') }}" size="sm">
                    <x-icon name="plus" :size="14" /> {{ __('Adjust stock') }}
                </x-button>
            </div>
        </div>

        <div class="stat-grid-4">
            <div class="stat-card stat-card-mint">
                <p>{{ __('Locations') }}</p>
                <p>{{ number_format($summary['locations']) }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p>{{ __('In stock') }}</p>
                <p>{{ number_format($summary['skus']) }}</p>
            </div>
            <div class="stat-card stat-card-lavender">
                <p>{{ __('Stock lines') }}</p>
                <p>{{ number_format($summary['rows']) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p>{{ __('Low stock') }}</p>
                <p>{{ number_format($summary['low_stock']) }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.index') }}" class="filter-bar filter-bar-dense">
                <input type="hidden" name="view" value="{{ $filters['view'] }}">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Search product name or SKU...') }}"
                        class="ui-input !min-h-8 pl-9"
                    >
                </div>
                <x-form.select name="category" class="!min-h-8">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-form.select>
                @if ($viewMode === 'location')
                    <x-form.select name="location_id" class="!min-h-8">
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="stock" class="!min-h-8">
                        <option value="">{{ __('All stock') }}</option>
                        <option value="positive" @selected($filters['stock'] === 'positive')>{{ __('In stock') }}</option>
                        <option value="zero" @selected($filters['stock'] === 'zero')>{{ __('Zero') }}</option>
                        <option value="low" @selected($filters['stock'] === 'low')>{{ __('Low stock') }}</option>
                    </x-form.select>
                @elseif ($viewMode === 'product')
                    <x-form.select name="product_id" class="!min-h-8">
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($filters['product_id'] == $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </x-form.select>
                @endif
            </form>
        </x-card>

        <div class="view-segment" role="tablist" aria-label="{{ __('Inventory views') }}">
            @foreach (['combined' => __('Combined'), 'location' => __('Location-wise'), 'product' => __('Product-wise')] as $key => $label)
                <a
                    href="{{ route('inventory.index', array_filter(['view' => $key, 'location_id' => $filters['location_id'] ?: null, 'product_id' => $filters['product_id'] ?: null])) }}"
                    role="tab"
                    aria-selected="{{ $viewMode === $key ? 'true' : 'false' }}"
                    class="view-segment-tab {{ $viewMode === $key ? 'is-active' : '' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($viewMode === 'combined' && $matrix)
            <x-card :padding="false" class="inventory-matrix-card">
                {{-- Mobile: product cards with per-location stock --}}
                <div class="divide-y divide-[#e4ebe6] xl:hidden">
                    @forelse ($matrix['rows'] as $row)
                        <article class="space-y-2.5 px-3 py-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="truncate text-[13px] font-extrabold text-ink">{{ $row['product']->name }}</p>
                                        @if ($row['is_low'])
                                            <span class="status-pill status-pill-inactive">{{ __('Low') }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                        <span class="font-semibold text-ink-soft">{{ $row['product']->sku }}</span>
                                        <span class="px-1">·</span>
                                        {{ $row['product']->unitLabel() }}
                                    </p>
                                    <p class="mt-1 text-[11px] font-medium text-ink-muted">{{ $row['product']->packSummary() }}</p>
                                </div>
                                <div class="min-w-[5.5rem] shrink-0 rounded-lg border border-[#d9e8de] bg-[#f3faf5] px-2 py-1.5 text-right">
                                    <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Total') }}</p>
                                    <x-stock-qty :product="$row['product']" :quantity="$row['total']" class="items-end text-right" />
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach ($locations as $location)
                                    @php $cellQty = (float) ($row['stocks'][$location->id] ?? 0); @endphp
                                    <button
                                        type="button"
                                        class="inventory-stock-cell {{ $cellQty <= 0 ? 'is-empty' : '' }}"
                                        data-detail-preview
                                        data-url="{{ route('inventory.show', [$location, $row['product'], 'modal' => 1]) }}"
                                        data-title="{{ $row['product']->name }}"
                                        data-subtitle="{{ $location->name }} · {{ $row['product']->sku }} · {{ $row['product']->unitLabel() }}"
                                        data-loading="{{ __('Loading…') }}"
                                    >
                                        <p class="inventory-stock-cell-loc">{{ $location->code ?: $location->name }}</p>
                                        <x-stock-qty :product="$row['product']" :quantity="$cellQty" class="!gap-0.5" />
                                    </button>
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No products found.') }}</div>
                    @endforelse
                </div>

                {{-- Desktop matrix --}}
                <div class="hidden overflow-x-auto xl:block">
                    <table class="ui-table inventory-matrix-table">
                        <thead>
                            <tr>
                                <x-table.th class="inventory-matrix-product-col">{{ __('Product') }}</x-table.th>
                                @foreach ($locations as $location)
                                    <x-table.th class="text-center">
                                        <span class="block">{{ $location->code ?: $location->name }}</span>
                                        <span class="mt-0.5 block text-[10px] font-semibold normal-case tracking-normal text-ink-soft">{{ $location->name }}</span>
                                    </x-table.th>
                                @endforeach
                                <x-table.th class="text-center">{{ __('Total') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($matrix['rows'] as $row)
                                <tr>
                                    <x-table.td class="inventory-matrix-product-col">
                                        <div class="cell-stack">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="cell-title">{{ $row['product']->name }}</span>
                                                @if ($row['is_low'])
                                                    <span class="status-pill status-pill-inactive">{{ __('Low') }}</span>
                                                @endif
                                            </div>
                                            <p class="cell-meta">
                                                <span class="cell-code">{{ $row['product']->sku }}</span>
                                                · {{ $row['product']->unitLabel() }}
                                            </p>
                                            <p class="inventory-pack-chip">{{ $row['product']->packSummary() }}</p>
                                        </div>
                                    </x-table.td>
                                    @foreach ($locations as $location)
                                        @php $cellQty = (float) ($row['stocks'][$location->id] ?? 0); @endphp
                                        <x-table.td class="inventory-matrix-qty">
                                            <button
                                                type="button"
                                                class="inventory-stock-btn {{ $cellQty <= 0 ? 'is-empty' : '' }}"
                                                data-detail-preview
                                                data-url="{{ route('inventory.show', [$location, $row['product'], 'modal' => 1]) }}"
                                                data-title="{{ $row['product']->name }}"
                                                data-subtitle="{{ $location->name }} · {{ $row['product']->sku }} · {{ $row['product']->unitLabel() }}"
                                                data-loading="{{ __('Loading…') }}"
                                            >
                                                <x-stock-qty :product="$row['product']" :quantity="$cellQty" />
                                            </button>
                                        </x-table.td>
                                    @endforeach
                                    <x-table.td class="inventory-matrix-qty inventory-matrix-total">
                                        <x-stock-qty :product="$row['product']" :quantity="$row['total']" />
                                    </x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $locations->count() + 2 }}" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No products found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($matrix['rows']->isNotEmpty())
                    <p class="inventory-matrix-note">{{ __('Totals are shown per product. Different units (kg, L, piece) are not added together.') }}</p>
                @endif
            </x-card>
        @endif

        @if ($viewMode === 'location' && $locationFocus)
            <x-card :padding="false">
                <x-slot:header>
                    <div>
                        <h2 class="text-[13px] font-extrabold text-ink">{{ $locationFocus->name }}</h2>
                        <p class="text-[11px] font-medium text-ink-muted">{{ __('Independent stock for this location only') }}</p>
                    </div>
                </x-slot:header>

                <div class="divide-y divide-[#e4ebe6] xl:hidden">
                    @forelse ($rows as $row)
                        <article class="space-y-2 px-3 py-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-extrabold text-ink">{{ $row->product?->name }}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                        {{ $row->product?->sku }} · {{ $row->product?->packSummary() }}
                                    </p>
                                </div>
                                @if ($row->isLowStock())
                                    <span class="status-pill status-pill-inactive shrink-0">{{ __('Low') }}</span>
                                @endif
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('On hand') }}</p>
                                <div class="mt-0.5">
                                    <x-stock-qty :product="$row->product" :quantity="$row->quantity_on_hand" class="!gap-0.5" />
                                </div>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Reorder') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ number_format((float) ($row->product?->reorder_level ?? 0), 3) }} {{ $row->product?->unit?->abbreviation }}</p>
                            </div>
                            <div class="card-row-actions" data-cols="1">
                                <button
                                    type="button"
                                    data-detail-preview
                                    data-url="{{ route('inventory.show', [$locationFocus, $row->product, 'modal' => 1]) }}"
                                    data-title="{{ $row->product?->name }}"
                                    data-subtitle="{{ $locationFocus->name }} · {{ $row->product?->sku }} · {{ $row->product?->unit?->abbreviation }}"
                                    data-loading="{{ __('Loading…') }}"
                                >
                                    <x-icon name="eye" :size="14" />
                                </button>
                            </div>
                        </article>
                    @empty
                        <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No stock rows for this location yet.') }}</div>
                    @endforelse
                </div>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Product') }}</x-table.th>
                                <x-table.th>{{ __('On hand') }}</x-table.th>
                                <x-table.th>{{ __('Reorder') }}</x-table.th>
                                <x-table.th>{{ __('Last moved') }}</x-table.th>
                                <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <x-table.td>
                                        <p class="font-bold text-ink">{{ $row->product?->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $row->product?->sku }} · {{ $row->product?->packSummary() }}</p>
                                    </x-table.td>
                                    <x-table.td>
                                        <div class="flex flex-wrap items-start gap-2">
                                            <x-stock-qty :product="$row->product" :quantity="$row->quantity_on_hand" />
                                            @if ($row->isLowStock())
                                                <span class="rounded-full bg-accent-coral px-2 py-0.5 text-[10px] font-bold uppercase text-accent-coral-ink">{{ __('Low') }}</span>
                                            @endif
                                        </div>
                                    </x-table.td>
                                    <x-table.td>{{ number_format((float) ($row->product?->reorder_level ?? 0), 3) }}</x-table.td>
                                    <x-table.td class="text-xs text-ink-muted">{{ $row->last_moved_at?->translatedFormat('d M Y H:i') ?: '—' }}</x-table.td>
                                    <x-table.td class="text-right">
                                        <div class="table-actions">
                                            <button
                                                type="button"
                                                class="table-action"
                                                title="{{ __('View') }}"
                                                data-detail-preview
                                                data-url="{{ route('inventory.show', [$locationFocus, $row->product, 'modal' => 1]) }}"
                                                data-title="{{ $row->product?->name }}"
                                                data-subtitle="{{ $locationFocus->name }} · {{ $row->product?->sku }} · {{ $row->product?->unit?->abbreviation }}"
                                                data-loading="{{ __('Loading…') }}"
                                            >
                                                <x-icon name="eye" :size="14" />
                                            </button>
                                        </div>
                                    </x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No stock rows for this location yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator && $rows->hasPages())
                    <div class="border-t border-sidebar-border px-3 py-2.5">{{ $rows->links() }}</div>
                @endif
            </x-card>
        @endif

        @if ($viewMode === 'product' && $productFocus)
            <x-card :padding="false">
                <x-slot:header>
                    <div>
                        <h2 class="text-[13px] font-extrabold text-ink">{{ $productFocus->name }}</h2>
                        <p class="text-[11px] font-medium text-ink-muted">{{ $productFocus->sku }} · {{ $productFocus->packSummary() }} · {{ __('stock by location') }} · {{ __('Reorder') }} {{ number_format((float) $productFocus->reorder_level, 3) }} {{ $productFocus->unit?->abbreviation }}</p>
                    </div>
                </x-slot:header>

                <div class="divide-y divide-[#e4ebe6] xl:hidden">
                    @foreach ($rows as $row)
                        <article class="space-y-2 px-3 py-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-extrabold text-ink">{{ $row['location']->name }}</p>
                                    <p class="mt-0.5 text-[11px] text-ink-muted">{{ $row['location']->code }}</p>
                                </div>
                                @if ($row['is_low'])
                                    <span class="status-pill status-pill-inactive shrink-0">{{ __('Low stock') }}</span>
                                @else
                                    <span class="status-pill status-pill-active shrink-0">{{ __('OK') }}</span>
                                @endif
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('On hand') }}</p>
                                <div class="mt-0.5">
                                    <x-stock-qty :product="$productFocus" :quantity="$row['quantity_on_hand']" class="!gap-0.5" />
                                </div>
                            </div>
                            <div class="card-row-actions" data-cols="1">
                                <button
                                    type="button"
                                    data-detail-preview
                                    data-url="{{ route('inventory.show', [$row['location'], $productFocus, 'modal' => 1]) }}"
                                    data-title="{{ $productFocus->name }}"
                                    data-subtitle="{{ $row['location']->name }} · {{ $productFocus->sku }} · {{ $productFocus->unit?->abbreviation }}"
                                    data-loading="{{ __('Loading…') }}"
                                >
                                    <x-icon name="eye" :size="14" />
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('On hand') }}</x-table.th>
                                <x-table.th>{{ __('Status') }}</x-table.th>
                                <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <x-table.td class="font-bold text-ink">{{ $row['location']->name }}</x-table.td>
                                    <x-table.td>
                                        <x-stock-qty :product="$productFocus" :quantity="$row['quantity_on_hand']" />
                                    </x-table.td>
                                    <x-table.td>
                                        @if ($row['is_low'])
                                            <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Low stock') }}</span>
                                        @else
                                            <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('OK') }}</span>
                                        @endif
                                    </x-table.td>
                                    <x-table.td class="text-right">
                                        <div class="table-actions">
                                            <button
                                                type="button"
                                                class="table-action"
                                                title="{{ __('View') }}"
                                                data-detail-preview
                                                data-url="{{ route('inventory.show', [$row['location'], $productFocus, 'modal' => 1]) }}"
                                                data-title="{{ $productFocus->name }}"
                                                data-subtitle="{{ $row['location']->name }} · {{ $productFocus->sku }} · {{ $productFocus->unit?->abbreviation }}"
                                                data-loading="{{ __('Loading…') }}"
                                            >
                                                <x-icon name="eye" :size="14" />
                                            </button>
                                        </div>
                                    </x-table.td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif
    </div>
</x-layouts.app>
