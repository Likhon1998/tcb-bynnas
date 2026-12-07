<x-layouts.app :title="__('Workers')" :subtitle="__('Workforce directory for attendance and shipments')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Workers') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Workers can attend different locations on different days. Use attendance to record the actual site.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('attendance.index') }}" variant="secondary">{{ __('Attendance') }}</x-button>
                <x-button href="{{ route('workers.create') }}"><x-icon name="plus" :size="16" /> {{ __('Add worker') }}</x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Total') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['total']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Active') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['active']) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Inactive') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['inactive']) }}</p></div>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 lg:grid-cols-4">
                <div class="relative lg:col-span-2">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search name, mobile, type...') }}" class="ui-input pl-10">
                </div>
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
                </x-form.select>
                <div class="flex gap-2 lg:col-span-4">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                    <x-button href="{{ route('workers.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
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
                                        <span class="rounded-full bg-accent-mint font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                    @else
                                        <span class="rounded-full bg-accent-coral font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                    @endif
                                </x-table.td>
                                <x-table.td>
                                    <div class="flex justify-end">
                                        <x-detail-preview-trigger
                                            :url="route('workers.show', [$worker, 'modal' => 1])"
                                            :title="$worker->name"
                                            :subtitle="trim(($worker->location?->name ?: '').' · '.($worker->position ?: ''), ' ·')"
                                        />
                                        <a href="{{ route('workers.edit', $worker) }}" title="{{ __('Edit') }}"><x-icon name="pencil" :size="14" /></a>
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