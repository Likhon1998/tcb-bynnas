<x-layouts.app :title="__('Daily Worker Summary')" :subtitle="__('Workers and labour cost for a day')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Attendance') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Daily Worker Summary') }}</h1>
            </div>
            <x-button href="{{ route('attendance.index', ['date' => $date]) }}" variant="secondary">{{ __('Attendance list') }}</x-button>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 md:grid-cols-3">
                <input type="date" name="date" value="{{ $filters['date'] }}" class="ui-input">
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-button type="submit" variant="secondary">{{ __('Apply') }}</x-button>
            </form>
        </x-card>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Workers') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['workers']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Entries') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['entries']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Hours') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $summary['hours'], 2) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Labour cost') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $summary['labour_cost'], 2) }}</p></div>
        </div>

        <x-card :padding="false">
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Workers') }}</x-table.th>
                            <x-table.th>{{ __('Entries') }}</x-table.th>
                            <x-table.th>{{ __('Hours') }}</x-table.th>
                            <x-table.th>{{ __('Labour cost') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($byLocation as $row)
                            <tr>
                                <x-table.td class="font-bold">{{ $row['location']?->name }}</x-table.td>
                                <x-table.td>{{ $row['workers'] }}</x-table.td>
                                <x-table.td>{{ $row['entries'] }}</x-table.td>
                                <x-table.td>{{ $row['hours'] }}</x-table.td>
                                <x-table.td class="font-extrabold">{{ $row['labour_cost'] }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No attendance on this date.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>