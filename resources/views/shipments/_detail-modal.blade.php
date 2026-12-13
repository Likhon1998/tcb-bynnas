<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Products') }}</p>
            <p>{{ number_format($shipment->items->count()) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ $shipment->inventoryHasBeenPosted() ? __('Received qty') : __('Entered Qty') }}</p>
            <p>{{ number_format((float) $shipment->total_quantity, 3) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Expenses') }}</p>
            <p>{{ number_format((float) $shipment->expenses_total, 2) }}</p>
        </div>
        <div class="stat-card stat-card-coral">
            <p>{{ __('Landed total') }}</p>
            <p>{{ number_format((float) $shipment->landedTotal(), 2) }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $shipment->reference_number }}</h4>
            <p>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $shipment->status->badgeClasses() }}">{{ $shipment->status->label() }}</span>
                · {{ $shipment->location?->name }} · {{ $shipment->shipment_date?->translatedFormat('d M Y') }}
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Driver') }}</dt>
                <dd>{{ $shipment->driver_name ?: $shipment->driver?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Vehicle') }}</dt>
                <dd>{{ $shipment->vehicle_registration ?: $shipment->vehicle?->plate_number ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Supplier') }}</dt>
                <dd>{{ $shipment->supplier_name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Responsible') }}</dt>
                <dd class="whitespace-pre-wrap">{{ $shipment->responsible_person ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Chalan photo') }}</h4>
        </div>
        @include('shipments._photo-gallery')
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Products') }}</h4>
            <p>{{ $shipment->inventoryHasBeenPosted() ? __('Expected vs received') : __('Expected vs entered') }}</p>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Product') }}</x-table.th>
                        <x-table.th>{{ __('Expected') }}</x-table.th>
                        <x-table.th>{{ $shipment->inventoryHasBeenPosted() ? __('Received') : __('Entered Qty') }}</x-table.th>
                        @if (! $shipment->inventoryHasBeenPosted())
                            <x-table.th>{{ __('Live stock') }}</x-table.th>
                        @endif
                        <x-table.th>{{ __('Shortage') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($shipment->items->take(12) as $item)
                        @php $shortage = $item->shortage(); @endphp
                        <tr>
                            <x-table.td class="font-bold">{{ $item->product?->name }}</x-table.td>
                            <x-table.td>{{ $item->expected_quantity !== null ? number_format((float) $item->expected_quantity, 3) : '—' }}</x-table.td>
                            <x-table.td class="font-bold">{{ number_format((float) $item->received_quantity, 3) }}</x-table.td>
                            @if (! $shipment->inventoryHasBeenPosted())
                                <x-table.td>{{ number_format((float) (($liveStock ?? [])[$item->product_id] ?? 0), 3) }}</x-table.td>
                            @endif
                            <x-table.td>
                                @if ($shortage === null)
                                    —
                                @elseif (bccomp($shortage, '0', 3) > 0)
                                    <span class="font-bold text-accent-coral-ink">{{ number_format((float) $shortage, 3) }}</span>
                                @else
                                    0.000
                                @endif
                            </x-table.td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-secondary" href="{{ route('shipments.print', $shipment) }}" target="_blank">{{ __('Print') }}</a>
        @if (auth()->user()?->canApproveChalan() && $shipment->awaitsApproval())
            <a class="detail-preview-btn is-secondary" href="{{ route('shipments.confirm', $shipment) }}">{{ __('Review and approve') }}</a>
        @elseif ($shipment->canBeCorrected())
            <a class="detail-preview-btn is-secondary" href="{{ route('shipments.edit', $shipment) }}">{{ __('Edit') }}</a>
        @endif
        <a class="detail-preview-btn is-primary" href="{{ route('shipments.show', $shipment) }}">{{ __('Open full page') }}</a>
    </div>
</div>