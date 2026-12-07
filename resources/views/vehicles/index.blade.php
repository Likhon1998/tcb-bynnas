<x-layouts.app :title="__('Vehicles')" :subtitle="__('Registration records for product transport')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Fleet') }}</p>
                <h1>{{ __('Vehicles') }}</h1>
                <p>{{ __('One vehicle may be driven by different drivers across shipments.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('fleet.index') }}" variant="secondary" size="sm">{{ __('Fleet hub') }}</x-button>
                <x-button href="{{ route('drivers.index') }}" variant="secondary" size="sm">{{ __('Drivers') }}</x-button>
                <x-button href="{{ route('vehicles.create') }}" size="sm">
                    <x-icon name="plus" :size="14" />
                    {{ __('Add Vehicle') }}
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p>{{ __('Total') }}</p><p>{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p>{{ __('Active') }}</p><p>{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p>{{ __('Inactive') }}</p><p>{{ number_format($summary['inactive']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('vehicles.index') }}" class="filter-bar filter-bar-dense">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search registration, type, name...') }}" class="ui-input !min-h-8 pl-9">
                </div>
                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm"><x-icon name="filter" :size="14" /> {{ __('Filter') }}</x-button>
                    @if ($filters['search'] || $filters['status'])
                        <x-button href="{{ route('vehicles.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($vehicles as $vehicle)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-extrabold text-ink">{{ $vehicle->displayName() }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $vehicle->type ?: __('No type') }}</p>
                            </div>
                            @if ($vehicle->is_active)
                                <span class="status-pill status-pill-active shrink-0">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive shrink-0">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Default driver') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $vehicle->defaultDriver?->name ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Shipments') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ $vehicle->shipments_count }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="3">
                            <x-detail-preview-trigger
                                :url="route('vehicles.show', [$vehicle, 'modal' => 1])"
                                :title="$vehicle->displayName()"
                                :subtitle="trim(($vehicle->type ?: '').' · '.($vehicle->defaultDriver?->name ?: ''), ' ·')"
                            />
                            <a href="{{ route('vehicles.edit', $vehicle) }}" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                            <form method="POST" action="{{ route('vehicles.toggle-status', $vehicle) }}">@csrf @method('PATCH')
                                <button type="submit" title="{{ __('Toggle status') }}"><x-icon name="power" :size="14" /></button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No vehicles found.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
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