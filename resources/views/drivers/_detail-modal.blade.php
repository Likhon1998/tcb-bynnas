<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Shipments') }}</p>
            <p>{{ number_format($driver->shipments_count) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Default vehicles') }}</p>
            <p>{{ number_format($driver->default_vehicles_count) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Transfers') }}</p>
            <p>{{ number_format($driver->stock_transfers_count) }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $driver->name }}</h4>
            <p>
                {{ $driver->phone }}
                @if ($driver->is_active)
                    · {{ __('Active') }}
                @else
                    · {{ __('Inactive') }}
                @endif
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Address') }}</dt>
                <dd>{{ \Illuminate\Support\Str::limit($driver->address ?: '—', 80) }}</dd>
            </div>
            <div>
                <dt>{{ __('Identification') }}</dt>
                <dd>{{ $driver->identificationSummary() }}</dd>
            </div>
            <div>
                <dt>{{ __('Notes') }}</dt>
                <dd>{{ \Illuminate\Support\Str::limit($driver->notes ?: '—', 80) }}</dd>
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
                        <x-table.th>{{ __('Vehicle') }}</x-table.th>
                        <x-table.th>{{ __('Date') }}</x-table.th>
                        <x-table.th>{{ __('Status') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shipments as $shipment)
                        <tr>
                            <x-table.td class="font-bold">{{ $shipment->reference_number }}</x-table.td>
                            <x-table.td>{{ $shipment->location?->name ?: '—' }}</x-table.td>
                            <x-table.td>{{ $shipment->vehicle?->displayName() ?: ($shipment->vehicle_registration ?: '—') }}</x-table.td>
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
        <a class="detail-preview-btn is-secondary" href="{{ route('drivers.edit', $driver) }}">{{ __('Edit') }}</a>
        <a class="detail-preview-btn is-primary" href="{{ route('drivers.show', $driver) }}">{{ __('Open full page') }}</a>
    </div>
</div>