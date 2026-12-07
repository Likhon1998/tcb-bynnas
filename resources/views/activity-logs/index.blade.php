<x-layouts.app :title="__('Activity Logs')" :subtitle="__('Audit trail of operational and security events')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Insights') }}</p>
                <h1>{{ __('Activity Logs') }}</h1>
                <p>{{ __('User, action, module, reference, timestamp and old/new values for audited events.') }}</p>
            </div>
        </div>

        <x-card>
            <form method="GET" class="filter-bar filter-bar-dense">
                <input type="search" name="search" value="{{ $filters['search'] }}" class="ui-input !min-h-8" placeholder="{{ __('Search action, reference, description') }}">
                <x-form.select name="module" class="!min-h-8">
                    <option value="">{{ __('All modules') }}</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected($filters['module'] === $module)>{{ $module }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm">{{ __('Filter') }}</x-button>
                    <x-button href="{{ route('activity-logs.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($logs as $log)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-extrabold text-ink">{{ $log->action }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $log->created_at?->format('d M Y H:i') }} · {{ $log->user?->name ?: __('System') }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-surface px-2 py-0.5 text-[10px] font-bold uppercase text-ink-muted">{{ $log->module ?: '—' }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Reference') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $log->reference ?: '—' }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $log->location?->name ?: '—' }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="1">
                            <x-detail-preview-trigger
                                :url="route('activity-logs.show', [$log, 'modal' => 1])"
                                :title="$log->action"
                                :subtitle="trim(($log->module ?: '').' · '.($log->user?->name ?: __('System')).' · '.($log->created_at?->format('d M Y H:i') ?: ''), ' ·')"
                            />
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No activity recorded yet.') }}</div>
                @endforelse
            </div>

            <div class="hidden xl:block">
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
                            <x-table.td>{{ $log->created_at?->format('d M Y H:i') }}</x-table.td>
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
            </div>
            <div class="border-t border-sidebar-border px-3 py-2.5">{{ $logs->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
