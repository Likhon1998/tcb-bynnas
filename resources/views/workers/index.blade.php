<x-layouts.app :title="__('Workers')" :subtitle="__('Workforce directory for attendance and shipments')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Operations') }}</p>
                <h1>{{ __('Workers') }}</h1>
                <p>{{ __('Workers can attend different locations on different days.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('attendance.index') }}" variant="secondary" size="sm">{{ __('Attendance') }}</x-button>
                <x-button href="{{ route('workers.create') }}" size="sm"><x-icon name="plus" :size="14" /> {{ __('Add worker') }}</x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p>{{ __('Total') }}</p><p>{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p>{{ __('Active') }}</p><p>{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p>{{ __('Inactive') }}</p><p>{{ number_format($summary['inactive']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" class="filter-bar filter-bar-dense">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search name, mobile, type...') }}" class="ui-input !min-h-8 pl-9">
                </div>
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm"><x-icon name="filter" :size="14" /> {{ __('Filter') }}</x-button>
                    <x-button href="{{ route('workers.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($workers as $worker)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('workers.show', $worker) }}" class="block truncate text-[13px] font-extrabold text-ink">{{ $worker->name }}</a>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $worker->phone ?: __('No mobile') }}</p>
                            </div>
                            @if ($worker->is_active)
                                <span class="status-pill status-pill-active shrink-0">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive shrink-0">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $worker->location?->name }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Type') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $worker->position ?: '—' }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="2">
                            <x-detail-preview-trigger
                                :url="route('workers.show', [$worker, 'modal' => 1])"
                                :title="$worker->name"
                                :subtitle="trim(($worker->location?->name ?: '').' · '.($worker->position ?: ''), ' ·')"
                            />
                            <a href="{{ route('workers.edit', $worker) }}" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No workers found.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Worker') }}</x-table.th>
                            <x-table.th>{{ __('Primary location') }}</x-table.th>
                            <x-table.th>{{ __('Type') }}</x-table.th>
                            <x-table.th>{{ __('Wage') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($workers as $worker)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('workers.show', $worker) }}" class="font-bold hover:text-brand-700">{{ $worker->name }}</a>
                                    <p>{{ $worker->phone ?: __('No mobile') }}</p>
                                </x-table.td>
                                <x-table.td>{{ $worker->location?->name }}</x-table.td>
                                <x-table.td>{{ $worker->position ?: '—' }}</x-table.td>
                                <x-table.td>{{ $worker->daily_wage !== null ? number_format((float) $worker->daily_wage, 2) : '—' }}</x-table.td>
                                <x-table.td>
                                    @if ($worker->is_active)
                                        <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                                    @else
                                        <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('workers.show', [$worker, 'modal' => 1])"
                                            :title="$worker->name"
                                            :subtitle="trim(($worker->location?->name ?: '').' · '.($worker->position ?: ''), ' ·')"
                                        />
                                        <a href="{{ route('workers.edit', $worker) }}" class="table-action" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No workers found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($workers->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $workers->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
