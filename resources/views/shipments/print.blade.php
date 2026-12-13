<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $shipment->reference_number }} — {{ __('Print') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet" />
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Manrope, system-ui, sans-serif;
            color: #1f2a24;
            background: #fff;
            padding: 32px;
        }
        h1 { margin: 0; font-size: 28px; }
        h2 { margin: 0 0 12px; font-size: 16px; }
        .muted { color: #66756c; font-size: 13px; }
        .header { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #d7e3db; padding-bottom: 16px; margin-bottom: 24px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 32px; margin-bottom: 24px; }
        .label { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: #7d8c84; }
        .value { margin-top: 4px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #d7e3db; padding: 10px 12px; text-align: left; font-size: 13px; }
        th { background: #f3f8f4; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
        .actions { margin-bottom: 20px; }
        .actions button {
            border: 0;
            background: #1f2a24;
            color: #fff;
            border-radius: 12px;
            padding: 10px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        @media print {
            .actions { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
    </div>

    <div class="header">
        <div>
            <div class="label">TCB Inventory</div>
            <h1>{{ $shipment->reference_number }}</h1>
            <p class="muted">{{ __('Daily shipment receiving record') }}</p>
        </div>
        <div style="text-align:right">
            <div class="label">{{ __('Status') }}</div>
            <div class="value">{{ $shipment->status->label() }}</div>
            <p class="muted">{{ $shipment->shipment_date?->translatedFormat('d M Y') }}
                @if ($shipment->arrival_time)
                    · {{ \Illuminate\Support\Str::of($shipment->arrival_time)->substr(0, 5) }}
                @endif
            </p>
        </div>
    </div>

    <div class="grid">
        <div>
            <div class="label">{{ __('Location') }}</div>
            <div class="value">{{ $shipment->location?->name }}</div>
        </div>
        <div>
            <div class="label">{{ __('Responsible persons') }}</div>
            <div class="value">{{ $shipment->responsible_person ?: '—' }}</div>
        </div>
        <div>
            <div class="label">{{ __('Driver') }}</div>
            <div class="value">{{ $shipment->driver_name ?: $shipment->driver?->name ?: '—' }}</div>
            <div class="muted">{{ $shipment->driver_phone ?: $shipment->driver?->phone ?: '' }}</div>
        </div>
        <div>
            <div class="label">{{ __('Vehicle') }}</div>
            <div class="value">{{ $shipment->vehicle_registration ?: $shipment->vehicle?->plate_number ?: '—' }}</div>
            <div class="muted">{{ $shipment->vehicle_type ?: $shipment->vehicle?->type ?: '' }}</div>
        </div>
    </div>

    <h2>{{ __('Products') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Product') }}</th>
                <th>{{ __('Expected') }}</th>
                <th>{{ $shipment->inventoryHasBeenPosted() ? __('Received') : __('Entered Qty') }}</th>
                <th>{{ __('Unit') }}</th>
                <th>{{ __('Shortage') }}</th>
                <th>{{ __('Notes') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($shipment->items as $item)
                <tr>
                    <td>{{ $item->product?->name }}<div class="muted">{{ $item->product?->sku }}</div></td>
                    <td>{{ $item->expected_quantity !== null ? number_format((float) $item->expected_quantity, 3) : '—' }}</td>
                    <td>{{ number_format((float) $item->received_quantity, 3) }}</td>
                    <td>{{ $item->unit_name ?: '—' }}</td>
                    <td>{{ $item->shortage() !== null ? number_format((float) $item->shortage(), 3) : '—' }}</td>
                    <td>{{ $item->notes ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>{{ __('Delivery expenses') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Expense name') }}</th>
                <th>{{ __('Notes') }}</th>
                <th>{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shipment->expenses as $expense)
                <tr>
                    <td>{{ $expense->title }}</td>
                    <td>{{ $expense->notes ?: '—' }}</td>
                    <td>{{ number_format((float) $expense->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">{{ __('No delivery expenses recorded.') }}</td></tr>
            @endforelse
            @if ($shipment->expenses->isNotEmpty())
                <tr>
                    <td colspan="2"><strong>{{ __('Expenses total') }}</strong></td>
                    <td><strong>{{ number_format((float) $shipment->expenses_total, 2) }}</strong></td>
                </tr>
                <tr>
                    <td colspan="2"><strong>{{ __('Landed total') }}</strong></td>
                    <td><strong>{{ number_format((float) $shipment->landedTotal(), 2) }}</strong></td>
                </tr>
            @endif
        </tbody>
    </table>

    <h2>{{ __('Unloaders') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Worker') }}</th>
                <th>{{ __('Responsibility') }}</th>
                <th>{{ __('Location') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($shipment->shipmentWorkers as $worker)
                <tr>
                    <td>{{ $worker->worker_name ?: '—' }}</td>
                    <td>{{ $worker->role ?: '—' }}</td>
                    <td>{{ $worker->location_name ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="3">{{ __('No workers recorded.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="grid">
        <div>
            <div class="label">{{ __('Created by') }}</div>
            <div class="value">{{ $shipment->creator?->name ?: '—' }}</div>
            <div class="muted">{{ $shipment->created_at?->translatedFormat('d M Y H:i') }}</div>
        </div>
        <div>
            <div class="label">{{ __('Confirmed by') }}</div>
            <div class="value">{{ $shipment->confirmer?->name ?: '—' }}</div>
            <div class="muted">{{ $shipment->inventory_posted_at?->translatedFormat('d M Y H:i') ?: __('Inventory not posted') }}</div>
        </div>
    </div>

    @if ($shipment->photos->isNotEmpty())
        <div style="margin-top: 24px;">
            <div class="label">{{ __('Chalan photo') }}</div>
            <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:10px;">
                @foreach ($shipment->photos as $photo)
                    <img src="{{ $photo->imageUrl() }}" alt="{{ __('Chalan photo') }}" style="max-width: 240px; max-height: 240px; border: 1px solid #d7e3db; border-radius: 8px;">
                @endforeach
            </div>
        </div>
    @endif

    @if ($shipment->notes)
        <div style="margin-top: 24px;">
            <div class="label">{{ __('Notes') }}</div>
            <div class="value" style="font-weight:500">{{ $shipment->notes }}</div>
        </div>
    @endif
</body>
</html>