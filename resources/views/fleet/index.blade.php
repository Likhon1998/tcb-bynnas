<x-layouts.app :title="__('Drivers & Vehicles')" :subtitle="__('Fleet records for shipments and transfers')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Drivers & Vehicles') }}</h1>
                <p class="mt-1 max-w-2xl text-sm font-medium text-ink-muted">
                    {{ __('Record transporters independently. Each shipment stores the actual driver and vehicle used that day.') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('drivers.create') }}" variant="secondary">
                    <x-icon name="plus" :size="16" />
                    {{ __('Add Driver') }}
                </x-button>
                <x-button href="{{ route('vehicles.create') }}">
                    <x-icon name="plus" :size="16" />
                    {{ __('Add Vehicle') }}
                </x-button>
            </div>
        </div>

        <div class="grid gap-1.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint">
                <p class="text-sm font-bold opacity-80">{{ __('Drivers') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($summary['drivers']) }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p class="text-sm font-bold opacity-80">{{ __('Active Drivers') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($summary['active_drivers']) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p class="text-sm font-bold opacity-80">{{ __('Vehicles') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($summary['vehicles']) }}</p>
            </div>
            <div class="stat-card stat-card-lavender">
                <p class="text-sm font-bold opacity-80">{{ __('Active Vehicles') }}</p>
                <p class="mt-2 text-xl font-bold">{{ number_format($summary['active_vehicles']) }}</p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Drivers') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Manage transporter profiles') }}</p>
                    </div>
                    <x-button href="{{ route('drivers.index') }}" size="sm" variant="secondary">{{ __('View all') }}</x-button>
                </x-slot:header>

                <div class="space-y-2">
                    @forelse ($recentDrivers as $driver)
                        <a href="{{ route('drivers.show', $driver) }}" class="flex items-center justify-between rounded-2xl bg-surface px-3 py-2.5 transition hover:bg-accent-mint/50">
                            <div>
                                <p class="text-sm font-bold text-ink">{{ $driver->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $driver->phone }}</p>
                            </div>
                            @if ($driver->is_active)
                                <span class="rounded-full bg-accent-mint px-2.5 py-1 text-[11px] font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                            @else
                                <span class="rounded-full bg-accent-coral px-2.5 py-1 text-[11px] font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                            @endif
                        </a>
                    @empty
                        <p class="text-sm text-ink-muted">{{ __('No drivers yet.') }}</p>
                    @endforelse
                </div>
            </x-card>

            <x-card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Vehicles') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Registration and default drivers') }}</p>
                    </div>
                    <x-button href="{{ route('vehicles.index') }}" size="sm" variant="secondary">{{ __('View all') }}</x-button>
                </x-slot:header>

                <div class="space-y-2">
                    @forelse ($recentVehicles as $vehicle)
                        <a href="{{ route('vehicles.show', $vehicle) }}" class="flex items-center justify-between rounded-2xl bg-surface px-3 py-2.5 transition hover:bg-accent-lavender/40">
                            <div>
                                <p class="text-sm font-bold text-ink">{{ $vehicle->displayName() }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $vehicle->type ?: __('No type') }}
                                    @if ($vehicle->defaultDriver)
                                        · {{ __('Default') }}: {{ $vehicle->defaultDriver->name }}
                                    @endif
                                </p>
                            </div>
                            @if ($vehicle->is_active)
                                <span class="rounded-full bg-accent-mint px-2.5 py-1 text-[11px] font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                            @else
                                <span class="rounded-full bg-accent-coral px-2.5 py-1 text-[11px] font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                            @endif
                        </a>
                    @empty
                        <p class="text-sm text-ink-muted">{{ __('No vehicles yet.') }}</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-base font-extrabold text-ink">{{ __('Shipment-ready selectors') }}</h2>
            <p class="mt-1 text-sm font-medium text-ink-muted">
                {{ __('These components are ready for the Shipment module. Vehicle default driver is only a suggestion.') }}
            </p>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <x-form.vehicle-select />
                <x-form.driver-select />
            </div>
        </x-card>
    </div>
</x-layouts.app>