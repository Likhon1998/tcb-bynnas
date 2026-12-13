<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Shipments') }}</p>
            <p>{{ number_format($vehicle->shipments_count) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Transfers') }}</p>
            <p>{{ number_format($vehicle->stock_transfers_count) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Capacity') }}</p>
            <p>{{ $vehicle->capacity !== null ? number_format((float) $vehicle->capacity, 0) : '—' }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $vehicle->displayName() }}</h4>
            <p>
                {{ $vehicle->plate_number }}
                @if ($vehicle->is_active)
                    · {{ __('Active') }}
                @else
                    · {{ __('Inactive') }}
                @endif
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Type') }}</dt>
                <dd>{{ $vehicle->type ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Default driver') }}</dt>
                <dd>{{ $vehicle->defaultDriver?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Notes') }}</dt>
                <dd>{{ \Illuminate\Support\Str::limit($vehicle->notes ?: '—', 80) }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Recent shipments') }}</h4>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Reference') }}</x-table.th>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Driver') }}</x-table.th>
                        <x-table.th>{{ __('Date') }}</x-table.th>
                        <x-table.th>{{ __('Status') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shipments as $shipment)
                        <tr>
                            <x-table.td class="font-bold">{{ $shipment->reference_number }}</x-table.td>
                            <x-table.td>{{ $shipment->location?->name ?: '—' }}</x-table.td>
                            <x-table.td>{{ $shipment->driver?->name ?: ($shipment->driver_name ?: '—') }}</x-table.td>
                            <x-table.td class="text-xs">{{ $shipment->shipment_date?->translatedFormat('d M Y') }}</x-table.td>
                            <x-table.td><span class="rounded-full bg-surface px-2 py-0.5 text-[10px] font-bold uppercase text-ink-muted">{{ $shipment->status->label() }}</span></x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-ink-muted">{{ __('No shipments yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-secondary" href="{{ route('vehicles.edit', $vehicle) }}">{{ __('Edit') }}</a>
        <a class="detail-preview-btn is-primary" href="{{ route('vehicles.show', $vehicle) }}">{{ __('Open full page') }}</a>
    </div>
</div>