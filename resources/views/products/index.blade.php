<x-layouts.app :title="__('Products')" :subtitle="__('Central product catalog for all locations')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Catalog') }}</p>
                <h1>{{ __('Products') }}</h1>
                <p>{{ __('Shared catalog. Inventory remains separate for each independent location.') }}</p>
            </div>

            @if (auth()->user()?->hasPermission('products.manage'))
                <div class="page-toolbar-actions">
                    <x-button href="{{ route('products.create') }}" size="sm">
                        <x-icon name="plus" :size="14" />
                        {{ __('Add product') }}
                    </x-button>
                </div>
            @endif
        </div>

        <div class="stat-grid-4">
            <div class="stat-card stat-card-mint">
                <p>{{ __('Total Products') }}</p>
                <p>{{ number_format($summary['total']) }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p>{{ __('Active') }}</p>
                <p>{{ number_format($summary['active']) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p>{{ __('Inactive') }}</p>
                <p>{{ number_format($summary['inactive']) }}</p>
            </div>
            <div class="stat-card stat-card-lavender">
                <p>{{ __('Categories') }}</p>
                <p>{{ number_format($summary['categories']) }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('products.index') }}" class="filter-bar filter-bar-products">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Search name, SKU, description...') }}"
                        class="ui-input !min-h-9 pl-9"
                    >
                </div>

                <x-form.select name="category" class="!min-h-9">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-form.select>

                <x-form.select name="status" class="!min-h-9">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                @if ($filters['search'] || $filters['status'] || $filters['category'])
                    <x-button href="{{ route('products.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                @endif
            </form>
        </x-card>

        <x-card :padding="false">
            {{-- Mobile product cards --}}
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($products as $product)
                    <article class="space-y-2.5 px-3 py-3">
                        <div class="flex items-start gap-2.5">
                            <div class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface">
                                @if ($product->imageUrl())
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-11 object-cover">
                                @else
                                    <x-icon name="package" :size="16" class="text-ink-soft" />
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('products.show', $product) }}" class="block truncate text-[13px] font-extrabold text-ink">
                                        {{ $product->name }}
                                    </a>
                                    @if ($product->is_active)
                                        <span class="status-pill status-pill-active shrink-0">{{ __('Active') }}</span>
                                    @else
                                        <span class="status-pill status-pill-inactive shrink-0">{{ __('Inactive') }}</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                    <span class="font-semibold text-ink-soft">{{ $product->sku }}</span>
                                    @if ($product->brand)
                                        <span class="px-1">·</span>{{ $product->brand->name }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Category') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $product->category?->name ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Stock overview') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ number_format((float) ($product->total_stock ?? 0), 3) }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Unit') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ $product->unit?->abbreviation ?: '—' }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $product->packSummary() }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Selling price') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ $product->catalogSellPriceDisplay() }}</p>
                                @if ($product->resolvedPrimarySellPrice() !== null)
                                    <p class="mt-0.5 text-[11px] text-ink-muted">{{ __('Per 1 :pack', ['pack' => $product->primarySellUnitLabel()]) }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="card-row-actions" data-cols="{{ auth()->user()?->hasPermission('products.manage') ? '4' : '1' }}">
                            <x-detail-preview-trigger
                                :url="route('products.show', [$product, 'modal' => 1])"
                                :title="$product->name"
                                :subtitle="trim(($product->sku ?: '').' · '.($product->brand?->name ?: '').' · '.($product->category?->name ?: ''), ' ·')"
                            />
                            @if (auth()->user()?->hasPermission('products.manage'))
                                <a href="{{ route('products.edit', $product) }}" title="{{ __('Edit') }}">
                                    <x-icon name="pencil" :size="14" />
                                </a>
                                <form method="POST" action="{{ route('products.toggle-status', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="{{ __('Toggle status') }}">
                                        <x-icon name="power" :size="14" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm(@js(__('Delete this product? Inventory history will be preserved.')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="!border-[#f0c9c9] !bg-[#fdecec] !text-[#c40000]" title="{{ __('Delete') }}">
                                        <x-icon name="trash-2" :size="14" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center">
                        <x-icon name="package" :size="22" class="mx-auto text-ink-soft" />
                        <p class="mt-2 text-[13px] font-bold text-ink">{{ __('No products found') }}</p>
                        <p class="mt-0.5 text-[12px] text-ink-muted">{{ __('Add a centrally defined product to use across all locations.') }}</p>
                        @if (auth()->user()?->hasPermission('products.manage'))
                            <div class="mt-3">
                                <x-button href="{{ route('products.create') }}" size="sm">
                                    <x-icon name="plus" :size="14" />
                                    {{ __('Add product') }}
                                </x-button>
                            </div>
                        @endif
                    </div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Category') }}</x-table.th>
                            <x-table.th>{{ __('Unit') }}</x-table.th>
                            <x-table.th>{{ __('Selling price') }}</x-table.th>
                            <x-table.th>{{ __('Stock overview') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <x-table.td>
                                    <div class="flex items-center">
                                        <div class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-md bg-surface">
                                            @if ($product->imageUrl())
                                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-11 object-cover">
                                            @else
                                                <x-icon name="package" :size="14" class="text-ink-soft" />
                                            @endif
                                        </div>
                                        <div class="cell-stack min-w-0">
                                            <a href="{{ route('products.show', $product) }}" class="cell-title">
                                                {{ $product->name }}
                                            </a>
                                            <p class="cell-meta">
                                                <span class="cell-code">{{ $product->sku }}</span>
                                                @if ($product->brand)
                                                    · {{ $product->brand->name }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </x-table.td>
                                <x-table.td>{{ $product->category?->name ?: '—' }}</x-table.td>
                                <x-table.td>
                                    <p>{{ $product->unit?->abbreviation ?: '—' }}</p>
                                    <p class="cell-meta">{{ $product->packSummary() }}</p>
                                </x-table.td>
                                <x-table.td>
                                    <div class="cell-stack">
                                        <span class="font-extrabold">{{ $product->catalogSellPriceDisplay() }}</span>
                                        @if ($product->resolvedPrimarySellPrice() !== null)
                                            <p class="cell-meta">{{ __('Per 1 :pack', ['pack' => $product->primarySellUnitLabel()]) }}</p>
                                        @endif
                                    </div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="cell-stack">
                                        <span class="metric-chip">
                                            {{ number_format((float) ($product->total_stock ?? 0), 3) }}
                                        </span>
                                        <p class="cell-meta">{{ __('Across all locations') }}</p>
                                    </div>
                                </x-table.td>
                                <x-table.td>
                                    @if ($product->is_active)
                                        <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                                    @else
                                        <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('products.show', [$product, 'modal' => 1])"
                                            :title="$product->name"
                                            :subtitle="trim(($product->sku ?: '').' · '.($product->brand?->name ?: '').' · '.($product->category?->name ?: '').' · '.($product->unit?->abbreviation ?: ''), ' ·')"
                                        />
                                        @if (auth()->user()?->hasPermission('products.manage'))
                                            <a href="{{ route('products.edit', $product) }}" class="table-action" title="{{ __('Edit') }}">
                                                <x-icon name="pencil" :size="14" />
                                            </a>
                                            <form method="POST" action="{{ route('products.toggle-status', $product) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="table-action" title="{{ __('Toggle status') }}">
                                                    <x-icon name="power" :size="14" />
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm(@js(__('Delete this product? Inventory history will be preserved.')))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="table-action text-accent-coral-ink" title="{{ __('Delete') }}">
                                                    <x-icon name="trash-2" :size="14" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center">
                                    <x-icon name="package" :size="22" class="mx-auto text-ink-soft" />
                                    <p class="mt-2 text-[13px] font-bold text-ink">{{ __('No products found') }}</p>
                                    <p class="mt-0.5 text-[12px] text-ink-muted">{{ __('Add a centrally defined product to use across all locations.') }}</p>
                                    @if (auth()->user()?->hasPermission('products.manage'))
                                        <div class="mt-3">
                                            <x-button href="{{ route('products.create') }}" size="sm">
                                                <x-icon name="plus" :size="14" />
                                                {{ __('Add product') }}
                                            </x-button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">
                    {{ $products->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
