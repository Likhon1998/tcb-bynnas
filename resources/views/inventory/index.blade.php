<x-layouts.app :title="__('Inventory')" :subtitle="__('Location-wise stock across independent business sites')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Location-wise Inventory') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Each location keeps independent stock. Closing stock is calculated from the ledger, never overwritten silently.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('inventory.ledger') }}" variant="secondary">{{ __('Ledger') }}</x-button>
                <x-button href="{{ route('inventory.low-stock') }}" variant="secondary">{{ __('Low stock') }}</x-button>
                <x-button href="{{ route('inventory.opening.create') }}" variant="secondary">{{ __('Opening stock') }}</x-button>
                <x-button href="{{ route('inventory.adjustments.create') }}">
                    <x-icon name="plus" :size="16" /> {{ __('Adjust stock') }}
                </x-button>
            </div>
        </div>

        <div class="grid gap-1.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Locations') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['locations']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Products in stock') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['skus']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Stock rows') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['rows']) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Low stock') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['low_stock']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.index') }}" class="grid gap-3 lg:grid-cols-6">
                <input type="hidden" name="view" value="{{ $filters['view'] }}">
                <div class="relative lg:col-span-2">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search product name or SKU...') }}" class="ui-input pl-10">
                </div>
                <x-form.select name="category">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-form.select>
                @if ($viewMode === 'location')
                    <x-form.select name="location_id">
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="stock">
                        <option value="">{{ __('All stock') }}</option>
                        <option value="positive" @selected($filters['stock'] === 'positive')>{{ __('In stock') }}</option>
                        <option value="zero" @selected($filters['stock'] === 'zero')>{{ __('Zero') }}</option>
                        <option value="low" @selected($filters['stock'] === 'low')>{{ __('Low stock') }}</option>
                    </x-form.select>
                @elseif ($viewMode === 'product')
                    <x-form.select name="product_id" class="lg:col-span-2">
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($filters['product_id'] == $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </x-form.select>
                @endif
                <div class="flex flex-wrap gap-2 lg:col-span-6">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                    <x-button href="{{ route('inventory.index', ['view' => $viewMode]) }}" variant="ghost">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <div class="flex flex-wrap gap-2">
            @foreach (['combined' => __('Combined'), 'location' => __('Location-wise'), 'product' => __('Product-wise')] as $key => $label)
                <a
                    href="{{ route('inventory.index', array_filter(['view' => $key, 'location_id' => $filters['location_id'] ?: null, 'product_id' => $filters['product_id'] ?: null])) }}"
                    class="rounded-2xl px-4 py-2 text-sm font-bold {{ $viewMode === $key ? 'bg-ink text-white' : 'bg-white text-ink border border-sidebar-border' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($viewMode === 'combined' && $matrix)
            <x-card :padding="false">
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Product') }}</x-table.th>
                                @foreach ($locations as $location)
                                    <x-table.th>{{ $location->code ?: $location->name }}</x-table.th>
                                @endforeach
                                <x-table.th>{{ __('Total') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($matrix['rows'] as $row)
                                <tr>
                                    <x-table.td>
                                        <p class="font-bold text-ink">{{ $row['product']->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $row['product']->sku }} · {{ $row['product']->unit?->abbreviation }}</p>
                                        @if ($row['is_low'])
                                            <span class="mt-1 inline-flex rounded-full bg-accent-coral px-2 py-0.5 text-[10px] font-bold uppercase text-accent-coral-ink">{{ __('Low') }}</span>
                                        @endif
                                    </x-table.td>
                                    @foreach ($locations as $location)
                                        <x-table.td>
                                            <button
                                                type="button"
                                                class="font-semibold text-ink hover:text-brand-700"
                                                data-detail-preview
                                                data-url="{{ route('inventory.show', [$location, $row['product'], 'modal' => 1]) }}"
                                                data-title="{{ $row['product']->name }}"
                                                data-subtitle="{{ $location->name }} · {{ $row['product']->sku }} · {{ $row['product']->unit?->abbreviation }}"
                                                data-loading="{{ __('Loading…') }}"
                                            >
                                                {{ number_format((float) $row['stocks'][$location->id], 3) }}
                                            </button>
                                        </x-table.td>
                                    @endforeach
                                    <x-table.td class="font-extrabold">{{ number_format((float) $row['total'], 3) }}</x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $locations->count() + 2 }}" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No products found.') }}</td></tr>
                            @endforelse
                        </tbody>
                        @if ($matrix['rows']->isNotEmpty())
                            <tfoot>
                                <tr class="bg-surface">
                                    <x-table.td class="font-extrabold">{{ __('Location totals') }}</x-table.td>
                                    @foreach ($locations as $location)
                                        <x-table.td class="font-bold">{{ number_format((float) $matrix['location_totals'][$location->id], 3) }}</x-table.td>
                                    @endforeach
                                    <x-table.td class="font-extrabold">{{ number_format((float) $matrix['grand_total'], 3) }}</x-table.td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </x-card>
        @endif

        @if ($viewMode === 'location' && $locationFocus)
            <x-card :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ $locationFocus->name }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Independent stock for this location only') }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto">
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
                                        <p class="text-xs text-ink-muted">{{ $row->product?->sku }} · {{ $row->product?->unit?->abbreviation }}</p>
                                    </x-table.td>
                                    <x-table.td>
                                        <span class="font-extrabold">{{ number_format((float) $row->quantity_on_hand, 3) }}</span>
                                        @if ($row->isLowStock())
                                            <span class="ml-2 rounded-full bg-accent-coral px-2 py-0.5 text-[10px] font-bold uppercase text-accent-coral-ink">{{ __('Low') }}</span>
                                        @endif
                                    </x-table.td>
                                    <x-table.td>{{ number_format((float) ($row->product?->reorder_level ?? 0), 3) }}</x-table.td>
                                    <x-table.td class="text-xs text-ink-muted">{{ $row->last_moved_at?->format('d M Y H:i') ?: '—' }}</x-table.td>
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
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ $productFocus->name }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ $productFocus->sku }} · {{ __('stock by location') }} · {{ __('Reorder') }} {{ number_format((float) $productFocus->reorder_level, 3) }} {{ $productFocus->unit?->abbreviation }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto">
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
                                    <x-table.td class="font-extrabold">{{ number_format((float) $row['quantity_on_hand'], 3) }}</x-table.td>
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