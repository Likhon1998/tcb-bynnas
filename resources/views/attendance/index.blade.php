<x-layouts.app :title="__('Daily Attendance')" :subtitle="__('Who worked where on each day')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Workforce') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Daily Attendance') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __("Attendance is tied to the actual location and date, not only the worker's primary site.") }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('attendance.daily-summary', ['date' => $filters['date']]) }}" variant="secondary">{{ __('Daily summary') }}</x-button>
                <x-button href="{{ route('attendance.monthly-report') }}" variant="secondary">{{ __('Monthly report') }}</x-button>
                <x-button href="{{ route('attendance.labour-cost') }}" variant="secondary">{{ __('Labour cost') }}</x-button>
                <x-button href="{{ route('attendance.create', ['date' => $filters['date'], 'location_id' => $filters['location_id']]) }}">
                    <x-icon name="plus" :size="16" /> {{ __('Record attendance') }}
                </x-button>
            </div>
        </div>

        <div class="grid gap-1.5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Workers') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['workers']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Entries') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['entries']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Hours') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $summary['hours'], 2) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Labour cost') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $summary['labour_cost'], 2) }}</p></div>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 md:grid-cols-4">
                <input type="date" name="date" value="{{ $filters['date'] }}" class="ui-input" required>
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search worker...') }}" class="ui-input">
                <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Worker') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Work type') }}</x-table.th>
                            <x-table.th>{{ __('Time') }}</x-table.th>
                            <x-table.th>{{ __('Hours') }}</x-table.th>
                            <x-table.th>{{ __('Wage') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $row)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('workers.show', $row->worker) }}" class="font-bold hover:text-brand-700">{{ $row->worker?->name }}</a>
                                    <p class="text-xs text-ink-muted">{{ $row->responsibility ?: '—' }}</p>
                                </x-table.td>
                                <x-table.td>{{ $row->location?->name }}</x-table.td>
                                <x-table.td>{{ $row->work_type?->label() ?: '—' }}</x-table.td>
                                <x-table.td class="text-xs">{{ $row->startTimeDisplay() ?: '—' }} – {{ $row->endTimeDisplay() ?: '—' }}</x-table.td>
                                <x-table.td>{{ $row->working_hours !== null ? number_format((float) $row->working_hours, 2) : '—' }}</x-table.td>
                                <x-table.td class="font-semibold">{{ $row->wage_amount !== null ? number_format((float) $row->wage_amount, 2) : '—' }}</x-table.td>
                                <x-table.td>
                                    <div class="flex justify-end gap-1.5">
                                        <a href="{{ route('attendance.edit', $row) }}" class="rounded-xl p-2 text-ink-muted hover:bg-surface"><x-icon name="pencil" :size="16" /></a>
                                        <form method="POST" action="{{ route('attendance.destroy', $row) }}" onsubmit="return confirm('{{ __('Remove this attendance entry?') }}')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rounded-xl p-2 text-ink-muted hover:bg-surface"><x-icon name="trash-2" :size="16" /></button>
                                        </form>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No attendance for this date/filter.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($attendances->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $attendances->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>