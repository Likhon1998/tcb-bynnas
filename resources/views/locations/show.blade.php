<x-layouts.app :title="$location->name" :subtitle="__('Independent business location details')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Location details') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $location->name }}</h1>
                    @if ($location->is_active)
                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                    @else
                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $location->code }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-button href="{{ route('locations.index') }}" variant="secondary">
                    {{ __('All locations') }}
                </x-button>
                <x-button href="{{ route('locations.edit', $location) }}" variant="secondary">
                    <x-icon name="pencil" :size="16" />
                    {{ __('Edit') }}
                </x-button>
                <form method="POST" action="{{ route('locations.toggle-status', $location) }}">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" :variant="$location->is_active ? 'danger' : 'primary'">
                        <x-icon name="power" :size="16" />
                        {{ $location->is_active ? __('Deactivate') : __('Activate') }}
                    </x-button>
                </form>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint">
                <p class="text-sm font-bold opacity-80">{{ __('Workers') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($location->workers_count) }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p class="text-sm font-bold opacity-80">{{ __('Inventory Items') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($location->inventories_count) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p class="text-sm font-bold opacity-80">{{ __('Shipments') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($location->shipments_count) }}</p>
            </div>
            <div class="stat-card stat-card-lavender">
                <p class="text-sm font-bold opacity-80">{{ __('Sales') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($location->sales_count) }}</p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Profile') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Contact and address') }}</p>
                    </div>
                </x-slot:header>

                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Contact person') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $location->contact_person ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Contact number') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $location->contact_number ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Address') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $location->fullAddress() ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Description') }}</dt>
                        <dd class="mt-1 font-medium leading-relaxed text-ink-muted">{{ $location->description ?: __('No description provided.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Local prices') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ __(':count products priced', ['count' => number_format($location->product_prices_count)]) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Stock Adjustments') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ number_format($location->stock_adjustments_count) }}</dd>
                    </div>
                </dl>
            </x-card>

            <div class="space-y-4 lg:col-span-2">
                <x-card :padding="false">
                    <x-slot:header>
                        <div class="px-5 pt-1">
                            <h2 class="text-base font-extrabold text-ink">{{ __('Recent shipments') }}</h2>
                            <p class="text-xs font-medium text-ink-muted">{{ __('Inbound activity for this location') }}</p>
                        </div>
                    </x-slot:header>

                    <div class="divide-y divide-sidebar-border">
                        @forelse ($recentShipments as $shipment)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <div>
                                    <p class="text-sm font-bold text-ink">{{ $shipment->reference_number }}</p>
                                    <p class="text-xs text-ink-muted">{{ $shipment->shipment_date?->format('d M Y') }} · {{ $shipment->supplier_name ?: __('No supplier') }}</p>
                                </div>
                                <span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-ink-muted">
                                    {{ $shipment->status->label() }}
                                </span>
                            </div>
                        @empty
                            <div class="px-5 py-8 text-center text-sm text-ink-muted">{{ __('No shipments recorded for this location yet.') }}</div>
                        @endforelse
                    </div>
                </x-card>

                <x-card :padding="false">
                    <x-slot:header>
                        <div class="px-5 pt-1">
                            <h2 class="text-base font-extrabold text-ink">{{ __('Recent sales') }}</h2>
                            <p class="text-xs font-medium text-ink-muted">{{ __('Distribution activity for this location') }}</p>
                        </div>
                    </x-slot:header>

                    <div class="divide-y divide-sidebar-border">
                        @forelse ($recentSales as $sale)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <div>
                                    <p class="text-sm font-bold text-ink">{{ $sale->reference_number }}</p>
                                    <p class="text-xs text-ink-muted">{{ $sale->sale_date?->format('d M Y') }} · {{ $sale->reference_number }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-extrabold text-ink">{{ number_format((float) $sale->total_amount, 2) }}</p>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">{{ $sale->status->label() }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-8 text-center text-sm text-ink-muted">{{ __('No sales recorded for this location yet.') }}</div>
                        @endforelse
                    </div>
                </x-card>
            </div>
        </div>

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Workers at this location') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Staff assigned to this independent unit') }}</p>
                </div>
            </x-slot:header>

            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Name') }}</x-table.th>
                            <x-table.th>{{ __('Position') }}</x-table.th>
                            <x-table.th>{{ __('Phone') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($workers as $worker)
                            <tr>
                                <x-table.td class="font-bold text-ink">{{ $worker->name }}</x-table.td>
                                <x-table.td>{{ $worker->position ?: '—' }}</x-table.td>
                                <x-table.td>{{ $worker->phone ?: '—' }}</x-table.td>
                                <x-table.td>
                                    @if ($worker->is_active)
                                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                    @else
                                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No workers assigned to this location yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>