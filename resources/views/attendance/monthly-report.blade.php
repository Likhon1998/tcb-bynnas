<x-layouts.app :title="__('Monthly Attendance Report')" :subtitle="__('Month-wise presence and labour cost')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Attendance') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Monthly Attendance Report') }}</h1>
            </div>
            <x-button href="{{ route('attendance.index') }}" variant="secondary">{{ __('Daily attendance') }}</x-button>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 lg:grid-cols-5">
                <input type="number" name="year" value="{{ $filters['year'] }}" class="ui-input" min="2020" max="2100">
                <select name="month" class="ui-input">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected((int) $filters['month'] === $m)>{{ \Illuminate\Support\Carbon::create()->month($m)->format('F') }}</option>
                    @endfor
                </select>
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
                <x-button type="submit" variant="secondary">{{ __('Generate') }}</x-button>
            </form>
        </x-card>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Days with work') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($report['days_present']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Workers') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($report['workers']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Hours') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $report['hours'], 2) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Labour cost') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $report['labour_cost'], 2) }}</p></div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-card :padding="false">
                <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('By location') }}</h2></div></x-slot:header>
                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('Days') }}</x-table.th>
                                <x-table.th>{{ __('Entries') }}</x-table.th>
                                <x-table.th>{{ __('Cost') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['by_location'] as $row)
                                <tr>
                                    <x-table.td class="font-bold">{{ $row['location_name'] }}</x-table.td>
                                    <x-table.td>{{ $row['days'] }}</x-table.td>
                                    <x-table.td>{{ $row['entries'] }}</x-table.td>
                                    <x-table.td>{{ $row['cost'] }}</x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No data.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card :padding="false">
                <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Entries') }}</h2></div></x-slot:header>
                <div class="overflow-x-auto max-h-[420px] table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Date') }}</x-table.th>
                                <x-table.th>{{ __('Worker') }}</x-table.th>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('Wage') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['rows'] as $row)
                                <tr>
                                    <x-table.td class="text-xs">{{ $row->attendance_date?->format('d M') }}</x-table.td>
                                    <x-table.td>{{ $row->worker?->name }}</x-table.td>
                                    <x-table.td>{{ $row->location?->name }}</x-table.td>
                                    <x-table.td>{{ $row->wage_amount !== null ? number_format((float) $row->wage_amount, 2) : '—' }}</x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No attendance this month.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>