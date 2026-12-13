<x-layouts.app :title="$driver->name" :subtitle="__('Driver profile and shipment history')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Driver details') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $driver->name }}</h1>
                    @if ($driver->is_active)
                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                    @else
                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $driver->phone }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('drivers.index') }}" variant="secondary">{{ __('All drivers') }}</x-button>
                <x-button href="{{ route('drivers.edit', $driver) }}" variant="secondary"><x-icon name="pencil" :size="16" /> {{ __('Edit') }}</x-button>
                <form method="POST" action="{{ route('drivers.toggle-status', $driver) }}">
                    @csrf @method('PATCH')
                    <x-button type="submit" :variant="$driver->is_active ? 'danger' : 'primary'">
                        <x-icon name="power" :size="16" />
                        {{ $driver->is_active ? __('Deactivate') : __('Activate') }}
                    </x-button>
                </form>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Shipments') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($driver->shipments_count) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Default Vehicles') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($driver->default_vehicles_count) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Transfers') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($driver->stock_transfers_count) }}</p></div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Profile') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Contact and identification') }}</p>
                    </div>
                </x-slot:header>
                <dl class="space-y-4 text-sm">
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Mobile') }}</dt><dd class="mt-1 font-semibold text-ink">{{ $driver->phone }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Address') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $driver->address ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Identification') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $driver->identificationSummary() }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Notes') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $driver->notes ?: '—' }}</dd></div>
                </dl>

                @if ($defaultVehicles->isNotEmpty())
                    <div class="mt-6 border-t border-sidebar-border pt-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-ink-soft">{{ __('Default for vehicles') }}</p>
                        <div class="mt-2 space-y-2">
                            @foreach ($defaultVehicles as $vehicle)
                                <a href="{{ route('vehicles.show', $vehicle) }}" class="block rounded-xl bg-surface px-3 py-2 text-sm font-semibold text-ink hover:bg-accent-mint/50">
                                    {{ $vehicle->displayName() }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>

            <x-card class="lg:col-span-2" :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ __('Shipment history') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Actual driver recorded on each shipment') }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Reference') }}</x-table.th>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('Vehicle used') }}</x-table.th>
                                <x-table.th>{{ __('Date') }}</x-table.th>
                                <x-table.th>{{ __('Status') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($shipments as $shipment)
                                <tr>
                                    <x-table.td class="font-bold text-ink">{{ $shipment->reference_number }}</x-table.td>
                                    <x-table.td>{{ $shipment->location?->name ?: '—' }}</x-table.td>
                                    <x-table.td>{{ $shipment->vehicle?->displayName() ?: ($shipment->vehicle_registration ?: '—') }}</x-table.td>
                                    <x-table.td>{{ $shipment->shipment_date?->translatedFormat('d M Y') }}</x-table.td>
                                    <x-table.td><span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-bold uppercase text-ink-muted">{{ $shipment->status->label() }}</span></x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No shipments recorded for this driver yet.') }}</td></tr>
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