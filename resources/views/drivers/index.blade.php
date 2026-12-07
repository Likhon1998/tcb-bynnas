<x-layouts.app :title="__('Drivers')" :subtitle="__('Transporter profiles for shipments')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Fleet') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Drivers') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('One driver may operate different vehicles on different days.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('fleet.index') }}" variant="secondary" size="sm">{{ __('Fleet hub') }}</x-button>
                <x-button href="{{ route('vehicles.index') }}" variant="secondary" size="sm">{{ __('Vehicles') }}</x-button>
                <x-button href="{{ route('drivers.create') }}" size="sm">
                    <x-icon name="plus" :size="14" />
                    {{ __('Add Driver') }}
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Total') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Active') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Inactive') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['inactive']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('drivers.index') }}" class="grid gap-3 md:grid-cols-[1fr_180px_auto_auto]">
                <div class="relative">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search name, mobile, license, NID...') }}" class="ui-input pl-10">
                </div>
                <x-form.select name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                @if ($filters['search'] || $filters['status'])
                    <x-button href="{{ route('drivers.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                @endif
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Driver') }}</x-table.th>
                            <x-table.th>{{ __('Identification') }}</x-table.th>
                            <x-table.th>{{ __('Shipments') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($drivers as $driver)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('drivers.show', $driver) }}" class="font-bold text-ink hover:text-brand-700">{{ $driver->name }}</a>
                                    <p class="text-xs text-ink-muted">{{ $driver->phone }}</p>
                                    <p class="text-xs text-ink-soft">{{ \Illuminate\Support\Str::limit($driver->address, 40) ?: __('No address') }}</p>
                                </x-table.td>
                                <x-table.td class="text-xs font-medium text-ink-muted">{{ $driver->identificationSummary() }}</x-table.td>
                                <x-table.td><span class="rounded-lg bg-surface px-2 py-1 text-xs font-bold">{{ $driver->shipments_count }}</span></x-table.td>
                                <x-table.td>
                                    @if ($driver->is_active)
                                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                    @else
                                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('drivers.show', [$driver, 'modal' => 1])"
                                            :title="$driver->name"
                                            :subtitle="trim(($driver->phone ?: '').' · '.($driver->is_active ? __('Active') : __('Inactive')), ' ·')"
                                        />
                                        <a href="{{ route('drivers.edit', $driver) }}" class="table-action" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                        <form method="POST" action="{{ route('drivers.toggle-status', $driver) }}">@csrf @method('PATCH')
                                            <button type="submit" class="table-action" title="{{ __('Toggle status') }}"><x-icon name="power" :size="14" /></button>
                                        </form>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No drivers found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($drivers->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $drivers->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>