<x-layouts.app :title="__('Drivers')" :subtitle="__('Transporter profiles for shipments')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Fleet') }}</p>
                <h1>{{ __('Drivers') }}</h1>
                <p>{{ __('One driver may operate different vehicles on different days.') }}</p>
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

        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p>{{ __('Total') }}</p><p>{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p>{{ __('Active') }}</p><p>{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p>{{ __('Inactive') }}</p><p>{{ number_format($summary['inactive']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('drivers.index') }}" class="filter-bar filter-bar-dense">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search name, mobile, license, NID...') }}" class="ui-input !min-h-8 pl-9">
                </div>
                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm"><x-icon name="filter" :size="14" /> {{ __('Filter') }}</x-button>
                    @if ($filters['search'] || $filters['status'])
                        <x-button href="{{ route('drivers.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($drivers as $driver)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('drivers.show', $driver) }}" class="block truncate text-[13px] font-extrabold text-ink">{{ $driver->name }}</a>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $driver->phone }}</p>
                            </div>
                            @if ($driver->is_active)
                                <span class="status-pill status-pill-active shrink-0">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive shrink-0">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Identification') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $driver->identificationSummary() }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Shipments') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ $driver->shipments_count }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="3">
                            <x-detail-preview-trigger
                                :url="route('drivers.show', [$driver, 'modal' => 1])"
                                :title="$driver->name"
                                :subtitle="trim(($driver->phone ?: '').' · '.($driver->is_active ? __('Active') : __('Inactive')), ' ·')"
                            />
                            <a href="{{ route('drivers.edit', $driver) }}" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                            <form method="POST" action="{{ route('drivers.toggle-status', $driver) }}">@csrf @method('PATCH')
                                <button type="submit" title="{{ __('Toggle status') }}"><x-icon name="power" :size="14" /></button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No drivers found.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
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