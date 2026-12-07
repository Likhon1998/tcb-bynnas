<x-layouts.app :title="__('Locations')" :subtitle="__('Independent TCB business units')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Operations') }}</p>
                <h1>{{ __('Locations') }}</h1>
                <p>{{ __('Independent units with own stock, sales and staff.') }}</p>
            </div>

            <div class="page-toolbar-actions">
                <x-button href="{{ route('locations.create') }}" size="sm">
                    <x-icon name="plus" :size="14" />
                    {{ __('Add location') }}
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3">
            <div class="stat-card stat-card-mint">
                <p>{{ __('Total Locations') }}</p>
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
        </div>

        <x-card>
            <form method="GET" action="{{ route('locations.index') }}" class="filter-bar filter-bar-locations">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input
                        type="search"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="{{ __('Search name, code, contact, city...') }}"
                        class="ui-input !min-h-8 pl-9"
                    >
                </div>

                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>

                <x-button type="submit" variant="secondary" size="sm">
                    <x-icon name="filter" :size="14" />
                    {{ __('Filter') }}
                </x-button>

                @if ($filters['search'] || $filters['status'])
                    <x-button href="{{ route('locations.index') }}" variant="ghost" size="sm">
                        {{ __('Clear') }}
                    </x-button>
                @endif
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($locations as $location)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('locations.show', $location) }}" class="block truncate text-[13px] font-extrabold text-ink">
                                    {{ $location->name }}
                                </a>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">
                                    <span class="font-semibold text-ink-soft">{{ $location->code }}</span>
                                    <span class="px-1">·</span>
                                    <span>{{ $location->fullAddress() ?: __('No address set') }}</span>
                                </p>
                            </div>
                            @if ($location->is_active)
                                <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                            @endif
                        </div>

                        <div class="rounded-xl border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-2">
                            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-ink-soft">{{ __('Contact') }}</p>
                            <p class="mt-0.5 text-[12px] font-bold text-ink">{{ $location->contact_person ?: '—' }}</p>
                            <p class="text-[11px] text-ink-muted">{{ $location->contact_number ?: __('No phone') }}</p>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <span class="metric-chip">{{ $location->workers_count }} {{ __('workers') }}</span>
                            <span class="metric-chip">{{ $location->inventories_count }} {{ __('stock') }}</span>
                            <span class="metric-chip">{{ $location->sales_count }} {{ __('sales') }}</span>
                        </div>

                        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3.5">
                            <x-detail-preview-trigger
                                :url="route('locations.show', [$location, 'modal' => 1])"
                                :title="$location->name"
                                :subtitle="trim(($location->code ?: '').' · '.($location->is_active ? __('Active') : __('Inactive')), ' ·')"
                                class="w-full"
                            />
                            <a
                                href="{{ route('locations.edit', $location) }}"
                                class="inline-flex min-h-8 items-center justify-center rounded-lg border border-[#d8e1db] bg-white text-ink"
                                title="{{ __('Edit') }}"
                            >
                                <x-icon name="pencil" :size="14" />
                            </a>
                            <form method="POST" action="{{ route('locations.toggle-status', $location) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="inline-flex min-h-8 w-full items-center justify-center rounded-lg border border-[#d8e1db] bg-white text-ink"
                                    title="{{ $location->is_active ? __('Deactivate') : __('Activate') }}"
                                >
                                    <x-icon name="{{ $location->is_active ? 'power' : 'circle-check' }}" :size="14" />
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center">
                        <x-icon name="map-pin" :size="22" class="mx-auto text-ink-soft" />
                        <p class="mt-2 text-[13px] font-bold text-ink">{{ __('No locations found') }}</p>
                        <p class="mt-0.5 text-[12px] text-ink-muted">{{ __('Create your first independent business location to get started.') }}</p>
                        <div class="mt-3">
                            <x-button href="{{ route('locations.create') }}" size="sm">
                                <x-icon name="plus" :size="14" />
                                {{ __('Add location') }}
                            </x-button>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Contact') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th>{{ __('Activity') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($locations as $location)
                            <tr>
                                <x-table.td>
                                    <div class="cell-stack">
                                        <a href="{{ route('locations.show', $location) }}" class="cell-title">
                                            {{ $location->name }}
                                        </a>
                                        <p class="cell-meta">
                                            <span class="cell-code">{{ $location->code }}</span>
                                            <span class="cell-sep">·</span>
                                            <span>{{ $location->fullAddress() ?: __('No address set') }}</span>
                                        </p>
                                    </div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="cell-stack">
                                        <span class="cell-title">{{ $location->contact_person ?: '—' }}</span>
                                        <p class="cell-meta">{{ $location->contact_number ?: __('No phone') }}</p>
                                    </div>
                                </x-table.td>
                                <x-table.td>
                                    @if ($location->is_active)
                                        <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                                    @else
                                        <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="metric-row">
                                        <span class="metric-chip">{{ $location->workers_count }} {{ __('workers') }}</span>
                                        <span class="metric-chip">{{ $location->inventories_count }} {{ __('stock') }}</span>
                                        <span class="metric-chip">{{ $location->sales_count }} {{ __('sales') }}</span>
                                    </div>
                                </x-table.td>
                                <x-table.td>
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('locations.show', [$location, 'modal' => 1])"
                                            :title="$location->name"
                                            :subtitle="trim(($location->code ?: '').' · '.($location->is_active ? __('Active') : __('Inactive')), ' ·')"
                                        />
                                        <a href="{{ route('locations.edit', $location) }}" class="table-action" title="{{ __('Edit') }}">
                                            <x-icon name="pencil" :size="14" />
                                        </a>
                                        <form method="POST" action="{{ route('locations.toggle-status', $location) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="table-action" title="{{ $location->is_active ? __('Deactivate') : __('Activate') }}">
                                                <x-icon name="{{ $location->is_active ? 'power' : 'circle-check' }}" :size="14" />
                                            </button>
                                        </form>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center">
                                    <x-icon name="map-pin" :size="22" class="mx-auto text-ink-soft" />
                                    <p class="mt-2 text-[13px] font-bold text-ink">{{ __('No locations found') }}</p>
                                    <p class="mt-0.5 text-[12px] text-ink-muted">{{ __('Create your first independent business location to get started.') }}</p>
                                    <div class="mt-3">
                                        <x-button href="{{ route('locations.create') }}" size="sm">
                                            <x-icon name="plus" :size="14" />
                                            {{ __('Add location') }}
                                        </x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($locations->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">
                    {{ $locations->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
