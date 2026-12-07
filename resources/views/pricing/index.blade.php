<x-layouts.app :title="__('Pricing')" :subtitle="__('Location-wise selling prices for TCB products')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Operations') }}</p>
                <h1>{{ __('Product Pricing') }}</h1>
                <p>{{ __('Each location keeps its own selling price. Changes are history-tracked and never rewrite past sales.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('pricing.history') }}" variant="secondary" size="sm">{{ __('Price history') }}</x-button>
                <x-button href="{{ route('pricing.create') }}" size="sm">
                    <x-icon name="plus" :size="14" />
                    {{ __('Set price') }}
                </x-button>
            </div>
        </div>

        <div class="stat-grid-4">
            <div class="stat-card stat-card-mint">
                <p>{{ __('Price rows') }}</p>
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
                <p>{{ __('Locations') }}</p>
                <p>{{ number_format($summary['locations']) }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('pricing.index') }}" class="filter-bar filter-bar-pricing">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Search product or location...') }}"
                        class="ui-input !min-h-8 pl-9"
                    >
                </div>
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="product_id" class="!min-h-8">
                    <option value="">{{ __('All products') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($filters['product_id'] == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <x-button type="submit" variant="secondary" size="sm">
                    <x-icon name="filter" :size="14" />
                    {{ __('Filter') }}
                </x-button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <x-button href="{{ route('pricing.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                @endif
            </form>
        </x-card>

        <x-card :padding="false">
            {{-- Mobile price cards --}}
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($prices as $price)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('pricing.show', $price) }}" class="block truncate text-[13px] font-extrabold text-ink">
                                    {{ $price->product?->name }}
                                </a>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                    <span class="font-semibold text-ink-soft">{{ $price->product?->sku }}</span>
                                    <span class="px-1">·</span>
                                    <span>{{ $price->product?->unit?->abbreviation ?: '—' }}</span>
                                </p>
                            </div>
                            @if ($price->is_active)
                                <span class="status-pill status-pill-active shrink-0">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive shrink-0">{{ __('Inactive') }}</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $price->location?->name ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Selling price') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ number_format((float) $price->selling_price, 2) }}</p>
                            </div>
                            <div class="col-span-2 rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-ink-soft">{{ __('Effective date') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ $price->effective_from?->format('d M Y') ?: '—' }}</p>
                            </div>
                        </div>

                        <div class="card-row-actions" data-cols="2">
                            <x-detail-preview-trigger
                                :url="route('pricing.show', [$price, 'modal' => 1])"
                                :title="$price->product?->name"
                                :subtitle="trim(($price->location?->name ?: '').' · '.number_format((float) $price->selling_price, 2), ' ·')"
                            />
                            <a href="{{ route('pricing.edit', $price) }}" title="{{ __('Edit') }}">
                                <x-icon name="pencil" :size="14" />
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center">
                        <x-icon name="tag" :size="22" class="mx-auto text-ink-soft" />
                        <p class="mt-2 text-[13px] font-bold text-ink">{{ __('No location prices found.') }}</p>
                        <div class="mt-3">
                            <x-button href="{{ route('pricing.create') }}" size="sm">
                                <x-icon name="plus" :size="14" />
                                {{ __('Set price') }}
                            </x-button>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Selling price') }}</x-table.th>
                            <x-table.th>{{ __('Effective date') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($prices as $price)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('pricing.show', $price) }}" class="font-bold text-ink hover:text-brand-700">{{ $price->product?->name }}</a>
                                    <p class="text-xs text-ink-muted">{{ $price->product?->sku }} · {{ $price->product?->unit?->abbreviation }}</p>
                                </x-table.td>
                                <x-table.td class="font-semibold">{{ $price->location?->name }}</x-table.td>
                                <x-table.td class="font-extrabold">{{ number_format((float) $price->selling_price, 2) }}</x-table.td>
                                <x-table.td>{{ $price->effective_from?->format('d M Y') ?: '—' }}</x-table.td>
                                <x-table.td>
                                    @if ($price->is_active)
                                        <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                                    @else
                                        <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('pricing.show', [$price, 'modal' => 1])"
                                            :title="$price->product?->name"
                                            :subtitle="trim(($price->location?->name ?: '').' · '.number_format((float) $price->selling_price, 2), ' ·')"
                                        />
                                        <a href="{{ route('pricing.edit', $price) }}" class="table-action" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No location prices found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($prices->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $prices->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
