<x-layouts.app :title="__('Activity Logs')" :subtitle="__('Audit trail of operational and security events')">
    <div class="page-stack">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Insights') }}</p>
            <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Activity Logs') }}</h1>
            <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('User, action, module, reference, timestamp and old/new values for audited events.') }}</p>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 lg:grid-cols-5">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="ui-input lg:col-span-2" placeholder="{{ __('Search action, reference, description') }}">
                <x-form.select name="module">
                    <option value="">{{ __('All modules') }}</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected($filters['module'] === $module)>{{ $module }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                    <x-button href="{{ route('activity-logs.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('When') }}</x-table.th>
                    <x-table.th>{{ __('User') }}</x-table.th>
                    <x-table.th>{{ __('Action') }}</x-table.th>
                    <x-table.th>{{ __('Module') }}</x-table.th>
                    <x-table.th>{{ __('Reference') }}</x-table.th>
                    <x-table.th>{{ __('Location') }}</x-table.th>
                    <x-table.th></x-table.th>
                </x-slot:head>
                @forelse ($logs as $log)
                    <tr>
                        <x-table.td class="whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</x-table.td>
                        <x-table.td>{{ $log->user?->name ?: __('System') }}</x-table.td>
                        <x-table.td class="font-semibold">{{ $log->action }}</x-table.td>
                        <x-table.td>{{ $log->module ?: '—' }}</x-table.td>
                        <x-table.td>{{ $log->reference ?: '—' }}</x-table.td>
                        <x-table.td>{{ $log->location?->name ?: '—' }}</x-table.td>
                        <x-table.td class="text-right">
                            <div class="table-actions">
                                <x-detail-preview-trigger
                                    :url="route('activity-logs.show', [$log, 'modal' => 1])"
                                    :title="$log->action"
                                    :subtitle="trim(($log->module ?: '').' · '.($log->user?->name ?: __('System')).' · '.($log->created_at?->format('d M Y H:i') ?: ''), ' ·')"
                                />
                            </div>
                        </x-table.td>
                    </tr>
                @empty
                    <tr><x-table.td colspan="7" class="text-ink-muted">{{ __('No activity recorded yet.') }}</x-table.td></tr>
                @endforelse
            </x-table.index>
            <div class="px-3 py-2.5">{{ $logs->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>