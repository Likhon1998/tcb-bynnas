<x-layouts.app :title="__('Daily Attendance')" :subtitle="__('Who worked where on each day')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Workforce') }}</p>
                <h1>{{ __('Daily Attendance') }}</h1>
                <p>{{ __("Attendance is tied to the actual location and date, not only the worker's primary site.") }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('attendance.daily-summary', ['date' => $filters['date']]) }}" variant="secondary" size="sm">{{ __('Daily summary') }}</x-button>
                <x-button href="{{ route('attendance.monthly-report') }}" variant="secondary" size="sm">{{ __('Monthly report') }}</x-button>
                <x-button href="{{ route('attendance.labour-cost') }}" variant="secondary" size="sm">{{ __('Labour cost') }}</x-button>
                <x-button href="{{ route('attendance.create', ['date' => $filters['date'], 'location_id' => $filters['location_id']]) }}" size="sm">
                    <x-icon name="plus" :size="14" /> {{ __('Record attendance') }}
                </x-button>
            </div>
        </div>

        <div class="stat-grid-4">
            <div class="stat-card stat-card-mint">
                <p>{{ __('Workers') }}</p>
                <p>{{ number_format($summary['workers']) }}</p>
            </div>
            <div class="stat-card stat-card-lime">
                <p>{{ __('Entries') }}</p>
                <p>{{ number_format($summary['entries']) }}</p>
            </div>
            <div class="stat-card stat-card-lavender">
                <p>{{ __('Hours') }}</p>
                <p>{{ number_format((float) $summary['hours'], 2) }}</p>
            </div>
            <div class="stat-card stat-card-coral">
                <p>{{ __('Labour cost') }}</p>
                <p>{{ number_format((float) $summary['labour_cost'], 2) }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" class="filter-bar-compact">
                <input type="date" name="date" value="{{ $filters['date'] }}" class="ui-input" required>
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search worker...') }}" class="ui-input">
                <x-button type="submit" variant="secondary" size="sm">
                    <x-icon name="filter" :size="14" /> {{ __('Filter') }}
                </x-button>
            </form>
        </x-card>

        <x-card :padding="false">
            {{-- Mobile cards --}}
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($attendances as $row)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('workers.show', $row->worker) }}" class="block truncate text-[13px] font-extrabold text-ink">
                                    {{ $row->worker?->name }}
                                </a>
                                <p class="mt-0.5 text-[11px] text-ink-muted">
                                    {{ $row->location?->name ?: '—' }}
                                    @if ($row->responsibility)
                                        <span class="px-1">·</span>{{ $row->responsibility }}
                                    @endif
                                </p>
                            </div>
                            <span class="rounded-full bg-surface px-2 py-0.5 text-[10px] font-bold text-ink">
                                {{ $row->work_type?->label() ?: '—' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Time') }}</p>
                                <p class="mt-0.5 text-[11px] font-bold text-ink">{{ $row->startTimeDisplay() ?: '—' }} – {{ $row->endTimeDisplay() ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Hours') }}</p>
                                <p class="mt-0.5 text-[11px] font-bold text-ink">{{ $row->working_hours !== null ? number_format((float) $row->working_hours, 2) : '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Wage') }}</p>
                                <p class="mt-0.5 text-[11px] font-bold text-ink">{{ $row->wage_amount !== null ? number_format((float) $row->wage_amount, 2) : '—' }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <a href="{{ route('attendance.edit', $row) }}" class="inline-flex min-h-8 items-center justify-center gap-1 rounded-lg border border-[#d8e1db] bg-white text-[12px] font-bold text-ink">
                                <x-icon name="pencil" :size="14" /> {{ __('Edit') }}
                            </a>
                            <form method="POST" action="{{ route('attendance.destroy', $row) }}" onsubmit="return confirm('{{ __('Remove this attendance entry?') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex min-h-8 w-full items-center justify-center gap-1 rounded-lg border border-[#f0c9c9] bg-[#fdecec] text-[12px] font-bold text-[#c40000]">
                                    <x-icon name="trash-2" :size="14" /> {{ __('Delete') }}
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No attendance for this date/filter.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto lg:block">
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
