<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Attendance days') }}</p>
            <p>{{ number_format($worker->attendances_count) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Shipments') }}</p>
            <p>{{ number_format($worker->shipments_count) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Daily wage') }}</p>
            <p>{{ $worker->daily_wage !== null ? number_format((float) $worker->daily_wage, 2) : '—' }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $worker->name }}</h4>
            <p>
                {{ $worker->location?->name }}
                @if ($worker->is_active)
                    · {{ __('Active') }}
                @else
                    · {{ __('Inactive') }}
                @endif
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Phone') }}</dt>
                <dd>{{ $worker->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Worker type') }}</dt>
                <dd>{{ $worker->position ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Address') }}</dt>
                <dd>{{ \Illuminate\Support\Str::limit($worker->address ?: '—', 80) }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Recent attendance') }}</h4>
        </div>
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
                            <x-table.td class="text-xs">{{ $row->attendance_date?->translatedFormat('d M Y') }}</x-table.td>
                            <x-table.td>{{ $row->location?->name }}</x-table.td>
                            <x-table.td>{{ $row->work_type?->label() ?: '—' }}</x-table.td>
                            <x-table.td>{{ $row->wage_amount !== null ? number_format((float) $row->wage_amount, 2) : '—' }}</x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-ink-muted">{{ __('No attendance yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Shipment participation') }}</h4>
        </div>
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
                            <x-table.td class="text-xs">{{ $shipment->shipment_date?->translatedFormat('d M Y') }}</x-table.td>
                            <x-table.td>{{ $shipment->location?->name }}</x-table.td>
                            <x-table.td>{{ $shipment->participation_role ?: '—' }}</x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-ink-muted">{{ __('No assignments.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-secondary" href="{{ route('workers.edit', $worker) }}">{{ __('Edit') }}</a>
        <a class="detail-preview-btn is-primary" href="{{ route('workers.show', $worker) }}">{{ __('Open full page') }}</a>
    </div>
</div>