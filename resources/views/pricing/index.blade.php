<x-layouts.app :title="__('Pricing')" :subtitle="__('Location-wise selling prices for TCB products')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Product Pricing') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Each location keeps its own selling price. Changes are history-tracked and never rewrite past sales.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('pricing.history') }}" variant="secondary">{{ __('Price history') }}</x-button>
                <x-button href="{{ route('pricing.create') }}">
                    <x-icon name="plus" :size="16" />
                    {{ __('Set price') }}
                </x-button>
            </div>
        </div>

        <div class="grid gap-1.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Price rows') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Active') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Inactive') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['inactive']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Locations priced') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['locations']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('pricing.index') }}" class="grid gap-3 lg:grid-cols-5">
                <div class="relative lg:col-span-2">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search product or location...') }}" class="ui-input pl-10">
                </div>
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="product_id">
                    <option value="">{{ __('All products') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($filters['product_id'] == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <div class="flex flex-wrap gap-2 lg:col-span-5">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <x-button href="{{ route('pricing.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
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
                                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                    @else
                                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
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