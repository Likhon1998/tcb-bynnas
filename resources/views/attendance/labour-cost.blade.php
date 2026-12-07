<x-layouts.app :title="__('Daily Labour Cost')" :subtitle="__('Wage totals from attendance entries')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Attendance') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Daily Labour Cost') }}</h1>
            </div>
            <x-button href="{{ route('attendance.index') }}" variant="secondary">{{ __('Attendance') }}</x-button>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 lg:grid-cols-5">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input">
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="worker_id">
                    <option value="">{{ __('All workers') }}</option>
                    @foreach ($workers as $worker)
                        <option value="{{ $worker->id }}" @selected($filters['worker_id'] == $worker->id)>{{ $worker->name }}</option>
                    @endforeach
                </x-form.select>
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            </form>
        </x-card>

        <div class="stat-card stat-card-coral max-w-sm">
            <p class="text-sm font-bold opacity-80">{{ __('Total labour cost') }}</p>
            <p class="mt-2 text-xl font-bold">{{ number_format((float) $total, 2) }}</p>
        </div>

        <x-card :padding="false">
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Date') }}</x-table.th>
                            <x-table.th>{{ __('Worker') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Work type') }}</x-table.th>
                            <x-table.th>{{ __('Hours') }}</x-table.th>
                            <x-table.th>{{ __('Wage') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <x-table.td>{{ $row->attendance_date?->format('d M Y') }}</x-table.td>
                                <x-table.td class="font-semibold">{{ $row->worker?->name }}</x-table.td>
                                <x-table.td>{{ $row->location?->name }}</x-table.td>
                                <x-table.td>{{ $row->work_type?->label() ?: '—' }}</x-table.td>
                                <x-table.td>{{ $row->working_hours !== null ? number_format((float) $row->working_hours, 2) : '—' }}</x-table.td>
                                <x-table.td class="font-extrabold">{{ $row->wage_amount !== null ? number_format((float) $row->wage_amount, 2) : '—' }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No labour cost rows for this period.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>