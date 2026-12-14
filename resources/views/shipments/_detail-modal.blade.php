<div class="detail-preview detail-preview-shipment">
    <div class="detail-preview-summary">
        <div>
            <span>{{ __('Products') }}</span>
            <strong>{{ number_format($shipment->items->count()) }}</strong>
        </div>
        <div>
            <span>{{ $shipment->inventoryHasBeenPosted() ? __('Received qty') : __('Entered Qty') }}</span>
            <strong>{{ number_format((float) $shipment->total_quantity, 3) }}</strong>
        </div>
        <div>
            <span>{{ __('Expenses') }}</span>
            <strong>{{ number_format((float) $shipment->expenses_total, 2) }}</strong>
        </div>
        <div>
            <span>{{ __('Landed total') }}</span>
            <strong>{{ number_format((float) $shipment->landedTotal(), 2) }}</strong>
        </div>
    </div>

    <section class="detail-preview-section">
        <header class="detail-preview-section-head">
            <h4>{{ __('Transport details') }}</h4>
        </header>
        <table class="detail-preview-kv">
            <tbody>
                <tr>
                    <th>{{ __('Driver') }}</th>
                    <td>{{ $shipment->driver_name ?: $shipment->driver?->name ?: '—' }}</td>
                    <th>{{ __('Driver Mobile') }}</th>
                    <td>{{ $shipment->driver_phone ?: $shipment->driver?->phone ?: '—' }}</td>
                </tr>
                <tr>
                    <th>{{ __('Vehicle') }}</th>
                    <td>{{ $shipment->vehicle_registration ?: $shipment->vehicle?->plate_number ?: '—' }}</td>
                    <th>{{ __('Vehicle Type') }}</th>
                    <td>{{ $shipment->vehicle_type ?: $shipment->vehicle?->type ?: '—' }}</td>
                </tr>
                <tr>
                    <th>{{ __('Supplier') }}</th>
                    <td>{{ $shipment->supplier_name ?: '—' }}</td>
                    <th>{{ __('Arrival Time') }}</th>
                    <td>{{ $shipment->arrival_time ? \Illuminate\Support\Str::of($shipment->arrival_time)->substr(0, 5) : '—' }}</td>
                </tr>
                <tr>
                    <th>{{ __('Responsible persons') }}</th>
                    <td colspan="3">{{ $shipment->responsible_person ?: '—' }}</td>
                </tr>
                @if ($shipment->notes)
                    <tr>
                        <th>{{ __('Notes') }}</th>
                        <td colspan="3">{{ $shipment->notes }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </section>

    <section class="detail-preview-section">
        <header class="detail-preview-section-head">
            <h4>{{ __('Chalan photo') }}</h4>
            @if ($shipment->photos->isNotEmpty())
                <span>{{ $shipment->photos->count() }}</span>
            @endif
        </header>
        <div class="detail-preview-photos">
            @include('shipments._photo-gallery')
        </div>
    </section>

    <section class="detail-preview-section">
        <header class="detail-preview-section-head">
            <h4>{{ __('Products') }}</h4>
            <p>{{ $shipment->inventoryHasBeenPosted() ? __('Expected vs received') : __('Expected vs entered') }}</p>
        </header>
        <div class="overflow-x-auto">
            <table class="detail-preview-data">
                <thead>
                    <tr>
                        <th>{{ __('Product') }}</th>
                        <th class="text-right">{{ __('Expected') }}</th>
                        <th class="text-right">{{ $shipment->inventoryHasBeenPosted() ? __('Received') : __('Entered Qty') }}</th>
                        @if (! $shipment->inventoryHasBeenPosted())
                            <th class="text-right">{{ __('Live stock') }}</th>
                        @endif
                        <th class="text-right">{{ __('Shortage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shipment->items->take(12) as $item)
                        @php $shortage = $item->shortage(); @endphp
                        <tr>
                            <td>
                                <strong>{{ $item->product?->name }}</strong>
                                @if ($item->product?->sku)
                                    <span>{{ $item->product->sku }}</span>
                                @endif
                            </td>
                            <td class="text-right">{{ $item->expected_quantity !== null ? number_format((float) $item->expected_quantity, 3) : '—' }}</td>
                            <td class="text-right is-strong">{{ number_format((float) $item->received_quantity, 3) }}</td>
                            @if (! $shipment->inventoryHasBeenPosted())
                                <td class="text-right">{{ number_format((float) (($liveStock ?? [])[$item->product_id] ?? 0), 3) }}</td>
                            @endif
                            <td class="text-right">
                                @if ($shortage === null)
                                    —
                                @elseif (bccomp($shortage, '0', 3) > 0)
                                    <span class="is-warn">{{ number_format((float) $shortage, 3) }}</span>
                                @else
                                    0.000
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="is-empty">{{ __('No products') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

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
