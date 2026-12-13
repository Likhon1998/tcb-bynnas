<x-layouts.app :title="$worker->name" :subtitle="__('Worker profile and work history')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Worker details') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-lg font-bold tracking-tight text-ink">{{ $worker->name }}</h1>
                    @if ($worker->is_active)
                        <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                    @else
                        <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $worker->phone ?: __('No mobile') }} · {{ $worker->location?->name }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('workers.index') }}" variant="secondary">{{ __('All workers') }}</x-button>
                <x-button href="{{ route('workers.edit', $worker) }}" variant="secondary"><x-icon name="pencil" :size="16" /> {{ __('Edit') }}</x-button>
                <form method="POST" action="{{ route('workers.toggle-status', $worker) }}">@csrf @method('PATCH')
                    <x-button type="submit" :variant="$worker->is_active ? 'danger' : 'primary'"><x-icon name="power" :size="16" /> {{ $worker->is_active ? __('Deactivate') : __('Activate') }}</x-button>
                </form>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Attendance days') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($worker->attendances_count) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Shipments') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($worker->shipments_count) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Daily wage') }}</p><p class="mt-2 text-xl font-bold">{{ $worker->daily_wage !== null ? number_format((float) $worker->daily_wage, 2) : '—' }}</p></div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Profile') }}</h2></x-slot:header>
                <dl class="space-y-4 text-sm">
                    <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Worker type') }}</dt><dd class="mt-1 font-semibold">{{ $worker->position ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Address') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $worker->address ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Notes') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $worker->notes ?: '—' }}</dd></div>
                </dl>
            </x-card>

            <x-card class="lg:col-span-2" :padding="false">
                <x-slot:header>
                    <div class="px-5 pt-1">
                        <h2 class="text-base font-extrabold text-ink">{{ __('Attendance history') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Actual location worked each day') }}</p>
                    </div>
                </x-slot:header>
                <div class="overflow-x-auto table-stack">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Date') }}</x-table.th>
                                <x-table.th>{{ __('Location') }}</x-table.th>
                                <x-table.th>{{ __('Work type') }}</x-table.th>
                                <x-table.th>{{ __('Wage') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($attendances as $row)
                                <tr>
                                    <x-table.td>{{ $row->attendance_date?->translatedFormat('d M Y') }}</x-table.td>
                                    <x-table.td>{{ $row->location?->name }}</x-table.td>
                                    <x-table.td>{{ $row->work_type?->label() ?: '—' }}</x-table.td>
                                    <x-table.td>{{ $row->wage_amount !== null ? number_format((float) $row->wage_amount, 2) : '—' }}</x-table.td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No attendance yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($attendances->hasPages())
                    <div class="border-t border-sidebar-border px-5 py-4">{{ $attendances->links() }}</div>
                @endif
            </x-card>
        </div>

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Shipment participation') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Selectable from worker database on shipments') }}</p>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Reference') }}</x-table.th>
                            <x-table.th>{{ __('Date') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Role') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shipments as $shipment)
                            <tr>
                                <x-table.td class="font-bold">{{ $shipment->reference_number }}</x-table.td>
                                <x-table.td>{{ $shipment->shipment_date?->translatedFormat('d M Y') }}</x-table.td>
                                <x-table.td>{{ $shipment->location?->name }}</x-table.td>
                                <x-table.td>{{ $shipment->participation_role ?: '—' }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No shipment assignments.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($shipments->hasPages())
                <div class="border-t border-sidebar-border px-5 py-4">{{ $shipments->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>