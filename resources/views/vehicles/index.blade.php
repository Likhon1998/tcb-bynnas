<x-layouts.app :title="__('Vehicles')" :subtitle="__('Registration records for product transport')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Fleet') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Vehicles') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('One vehicle may be driven by different drivers across shipments.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('fleet.index') }}" variant="secondary">{{ __('Fleet hub') }}</x-button>
                <x-button href="{{ route('drivers.index') }}" variant="secondary">{{ __('Drivers') }}</x-button>
                <x-button href="{{ route('vehicles.create') }}">
                    <x-icon name="plus" :size="16" />
                    {{ __('Add Vehicle') }}
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Total') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Active') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Inactive') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['inactive']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('vehicles.index') }}" class="grid gap-3 md:grid-cols-[1fr_180px_auto_auto]">
                <div class="relative">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search registration, type, name...') }}" class="ui-input pl-10">
                </div>
                <x-form.select name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                @if ($filters['search'] || $filters['status'])
                    <x-button href="{{ route('vehicles.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                @endif
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Vehicle') }}</x-table.th>
                            <x-table.th>{{ __('Type') }}</x-table.th>
                            <x-table.th>{{ __('Default driver') }}</x-table.th>
                            <x-table.th>{{ __('Shipments') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vehicles as $vehicle)
                            <tr>
                                <x-table.td>
                                    <button
                                        type="button"
                                        class="font-bold text-ink hover:text-brand-700 text-left"
                                        data-detail-preview
                                        data-url="{{ route('vehicles.show', [$vehicle, 'modal' => 1]) }}"
                                        data-title="{{ $vehicle->displayName() }}"
                                        data-subtitle="{{ trim(($vehicle->type ?: '').' · '.($vehicle->defaultDriver?->name ?: ''), ' ·') }}"
                                        data-loading="{{ __('Loading…') }}"
                                    >{{ $vehicle->displayName() }}</button>
                                    <p class="text-xs text-ink-soft">{{ \Illuminate\Support\Str::limit($vehicle->notes, 40) ?: __('No description') }}</p>
                                </x-table.td>
                                <x-table.td>{{ $vehicle->type ?: '—' }}</x-table.td>
                                <x-table.td>{{ $vehicle->defaultDriver?->name ?: '—' }}</x-table.td>
                                <x-table.td><span class="rounded-lg bg-surface px-2 py-1 text-xs font-bold">{{ $vehicle->shipments_count }}</span></x-table.td>
                                <x-table.td>
                                    @if ($vehicle->is_active)
                                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                    @else
                                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('vehicles.show', [$vehicle, 'modal' => 1])"
                                            :title="$vehicle->displayName()"
                                            :subtitle="trim(($vehicle->type ?: '').' · '.($vehicle->defaultDriver?->name ?: ''), ' ·')"
                                        />
                                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="table-action" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                        <form method="POST" action="{{ route('vehicles.toggle-status', $vehicle) }}">@csrf @method('PATCH')
                                            <button type="submit" class="table-action" title="{{ __('Toggle status') }}"><x-icon name="power" :size="14" /></button>
                                        </form>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No vehicles found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($vehicles->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $vehicles->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>