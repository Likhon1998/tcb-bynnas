<x-layouts.app :title="$product->name" :subtitle="__('Central product details and location stock overview')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex size-16 items-center justify-center overflow-hidden rounded-2xl bg-surface">
                    @if ($product->imageUrl())
                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-16 object-cover">
                    @else
                        <x-icon name="package" :size="24" class="text-ink-soft" />
                    @endif
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Product details') }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-3">
                        <h1 class="text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $product->name }}</h1>
                        @if ($product->is_active)
                            <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                        @else
                            <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $product->sku }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('products.index') }}" variant="secondary">{{ __('All products') }}</x-button>
                @if (auth()->user()?->hasPermission('products.manage'))
                    <x-button href="{{ route('products.edit', $product) }}" variant="secondary">
                        <x-icon name="pencil" :size="16" />
                        {{ __('Edit') }}
                    </x-button>
                    <form method="POST" action="{{ route('products.toggle-status', $product) }}">
                        @csrf
                        @method('PATCH')
                        <x-button type="submit" :variant="$product->is_active ? 'danger' : 'primary'">
                            <x-icon name="power" :size="16" />
                            {{ $product->is_active ? __('Deactivate') : __('Activate') }}
                        </x-button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint">
                <p class="text-sm font-bold opacity-80">{{ __('Category') }}</p>
                <p class="mt-2 text-xl font-extrabold">{{ $product->category?->name ?: '—' }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p class="text-sm font-bold opacity-80">{{ __('Unit') }}</p>
                <p class="mt-2 text-xl font-extrabold">{{ $product->unit?->name ?: '—' }} ({{ $product->unit?->abbreviation }})</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p class="text-sm font-bold opacity-80">{{ __('Selling price') }}</p>
                <p class="mt-2 text-xl font-extrabold">{{ $product->catalogSellPriceDisplay() }}</p>
                @if ($product->resolvedPrimarySellPrice() !== null)
                    <p class="mt-1 text-xs font-medium opacity-80">{{ __('Per 1 :pack', ['pack' => $product->primarySellUnitLabel()]) }}</p>
                @endif
            </div>
            <div class="stat-card stat-card-lavender">
                <p class="text-sm font-bold opacity-80">{{ __('Total Stock') }}</p>
                <p class="mt-2 text-xl font-extrabold">{{ number_format((float) $totalStock, 3) }}</p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Catalog info') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Central product definition') }}</p>
                    </div>
                </x-slot:header>

                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Brand') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $product->brand?->name ?: '—' }}</dd>
                    </div>
                    <div class="rounded-2xl border border-accent-mint/30 bg-accent-mint/10 px-3 py-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Pack size') }}</dt>
                        <dd class="mt-1 text-base font-extrabold text-ink">{{ $product->packSummary() }}</dd>
                        <dd class="mt-1 text-xs font-medium text-ink-muted">{{ __('Base unit') }}: {{ $product->unit?->name }} ({{ $product->unit?->abbreviation }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Description') }}</dt>
                        <dd class="mt-1 font-medium leading-relaxed text-ink-muted">{{ $product->description ?: __('No description provided.') }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card class="lg:col-span-2" :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ __('Product-wise inventory overview') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Stock is maintained independently per location') }}</p>
                    </div>
                </x-slot:header>

                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('Qty on hand') }}</x-table.th>
                                <x-table.th>{{ __('Local sell') }}</x-table.th>
                                <x-table.th>{{ __('Stock record') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($inventories as $row)
                                <tr>
                                    <x-table.td>
                                        <a href="{{ route('locations.show', $row['location']) }}" class="font-bold text-ink hover:text-brand-700">
                                            {{ $row['location']->name }}
                                        </a>
                                        <p class="text-xs text-ink-muted">{{ $row['location']->code }}</p>
                                    </x-table.td>
                                    <x-table.td class="font-extrabold">{{ number_format((float) $row['quantity_on_hand'], 3) }}</x-table.td>
                                    <x-table.td>{{ $row['selling_price'] !== null ? number_format((float) $row['selling_price'], 2) : '—' }}</x-table.td>
                                    <x-table.td>
                                        @if ($row['has_stock_record'])
                                            <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Present') }}</span>
                                        @else
                                            <span class="rounded-full bg-surface px-2.5 py-1 text-xs font-bold text-ink-muted">{{ __('None yet') }}</span>
                                        @endif
                                    </x-table.td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No locations available.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>