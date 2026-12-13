<x-layouts.app :title="$vehicle->displayName()" :subtitle="__('Vehicle profile and shipment history')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Vehicle details') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $vehicle->displayName() }}</h1>
                    @if ($vehicle->is_active)
                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                    @else
                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $vehicle->type ?: __('No type set') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('vehicles.index') }}" variant="secondary">{{ __('All vehicles') }}</x-button>
                <x-button href="{{ route('vehicles.edit', $vehicle) }}" variant="secondary"><x-icon name="pencil" :size="16" /> {{ __('Edit') }}</x-button>
                <form method="POST" action="{{ route('vehicles.toggle-status', $vehicle) }}">
                    @csrf @method('PATCH')
                    <x-button type="submit" :variant="$vehicle->is_active ? 'danger' : 'primary'">
                        <x-icon name="power" :size="16" />
                        {{ $vehicle->is_active ? __('Deactivate') : __('Activate') }}
                    </x-button>
                </form>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Shipments') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($vehicle->shipments_count) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Transfers') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($vehicle->stock_transfers_count) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Capacity') }}</p><p class="mt-2 text-xl font-bold">{{ $vehicle->capacity !== null ? number_format((float) $vehicle->capacity, 0) : '—' }}</p></div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Profile') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Registration and defaults') }}</p>
                    </div>
                </x-slot:header>
                <dl class="space-y-4 text-sm">
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Registration') }}</dt><dd class="mt-1 font-semibold text-ink">{{ $vehicle->plate_number }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Type') }}</dt><dd class="mt-1 font-semibold text-ink">{{ $vehicle->type ?: '—' }}</dd></div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Default driver') }}</dt>
                        <dd class="mt-1 font-semibold text-ink">
                            @if ($vehicle->defaultDriver)
                                <a href="{{ route('drivers.show', $vehicle->defaultDriver) }}" class="hover:text-brand-700">{{ $vehicle->defaultDriver->name }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Description') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $vehicle->notes ?: '—' }}</dd></div>
                </dl>
            </x-card>

            <x-card class="lg:col-span-2" :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ __('Shipment history') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Actual vehicle and driver preserved per shipment') }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Reference') }}</x-table.th>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('Driver used') }}</x-table.th>
                                <x-table.th>{{ __('Date') }}</x-table.th>
                                <x-table.th>{{ __('Status') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($shipments as $shipment)
                                <tr>
                                    <x-table.td class="font-bold text-ink">{{ $shipment->reference_number }}</x-table.td>
                                    <x-table.td>{{ $shipment->location?->name ?: '—' }}</x-table.td>
                                    <x-table.td>{{ $shipment->driver?->name ?: ($shipment->driver_name ?: '—') }}</x-table.td>
                                    <x-table.td>{{ $shipment->shipment_date?->translatedFormat('d M Y') }}</x-table.td>
                                    <x-table.td><span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-bold uppercase text-ink-muted">{{ $shipment->status->label() }}</span></x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No shipments recorded for this vehicle yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($shipments->hasPages())
                    <div class="border-t border-sidebar-border px-5 py-4">{{ $shipments->links() }}</div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>