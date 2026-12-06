<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Daily Summary — :label', ['label' => $summary['label']]) }}</title>
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet" />
    <style>
        body { font-family: Manrope, system-ui, sans-serif; color: #1f2a24; margin: 0; padding: 28px; }
        h1 { margin: 0; font-size: 24px; }
        h2 { margin: 22px 0 8px; font-size: 15px; }
        .muted { color: #66756c; font-size: 13px; }
        .actions { margin-bottom: 16px; }
        .actions button { border:0; background:#1f2a24; color:#fff; border-radius:12px; padding:10px 16px; font-weight:700; cursor:pointer; }
        .grid { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin:16px 0; }
        .card { background:#f3f8f4; border-radius:12px; padding:12px; }
        .label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#7d8c84; }
        .value { margin-top:6px; font-size:18px; font-weight:800; }
        table { width:100%; border-collapse:collapse; margin-bottom:14px; }
        th, td { border:1px solid #d7e3db; padding:8px 10px; text-align:left; font-size:12px; }
        th { background:#f3f8f4; font-size:11px; text-transform:uppercase; letter-spacing:.05em; }
        ul { margin:0; padding-left:18px; }
        @media print { .actions { display:none; } body { padding:0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ $mode === 'pdf' ? __('Print / Save as PDF') : __('Print summary') }}</button>
    </div>

    <div class="label">TCB Inventory</div>
    <h1>{{ __('Daily Business Summary') }}</h1>
    <p class="muted">{{ $summary['label'] }}</p>

    <div class="grid">
        <div class="card"><div class="label">{{ __('Shipments') }}</div><div class="value">{{ $summary['totals']['shipments'] }}</div></div>
        <div class="card"><div class="label">{{ __('Received') }}</div><div class="value">{{ number_format((float) $summary['totals']['products_received'], 3) }}</div></div>
        <div class="card"><div class="label">{{ __('Sales amount') }}</div><div class="value">{{ number_format((float) $summary['totals']['sales_amount'], 2) }}</div></div>
        <div class="card"><div class="label">{{ __('Qty sold') }}</div><div class="value">{{ number_format((float) $summary['totals']['quantity_sold'], 3) }}</div></div>
    </div>

    <h2>{{ __('Drivers') }}</h2>
    <p>{{ $summary['drivers']->implode(', ') ?: '—' }}</p>
    <h2>{{ __('Vehicles') }}</h2>
    <p>{{ $summary['vehicles']->implode(', ') ?: '—' }}</p>
    <h2>{{ __('Workers') }}</h2>
    <p>{{ $summary['workers']->implode(', ') ?: '—' }}</p>

    <h2>{{ __('Location-wise receiving') }}</h2>
    <table>
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Shipments') }}</th></tr></thead>
        <tbody>
        @foreach ($summary['receiving_by_location'] as $row)
            <tr><td>{{ $row['location'] }}</td><td>{{ $row['quantity'] }}</td><td>{{ $row['shipments'] }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <h2>{{ __('Location-wise sales') }}</h2>
    <table>
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Txns') }}</th></tr></thead>
        <tbody>
        @foreach ($summary['sales_by_location'] as $row)
            <tr><td>{{ $row['location'] }}</td><td>{{ $row['amount'] }}</td><td>{{ $row['quantity'] }}</td><td>{{ $row['transactions'] }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <h2>{{ __('Distributions') }}</h2>
    <table>
        <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Location') }}</th><th>{{ __('Qty') }}</th></tr></thead>
        <tbody>
        @forelse ($summary['distributions'] as $distribution)
            <tr>
                <td>{{ $distribution->reference_number }}</td>
                <td>{{ $distribution->location?->name }}</td>
                <td>{{ number_format((float) $distribution->items->sum('quantity'), 3) }}</td>
            </tr>
        @empty
            <tr><td colspan="3">{{ __('None') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('Remaining inventory') }}</h2>
    <table>
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Stock') }}</th></tr></thead>
        <tbody>
        @foreach ($summary['remaining_inventory'] as $row)
            <tr><td>{{ $row->location }}</td><td>{{ $row->stock }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <h2>{{ __('Stock adjustments') }}</h2>
    <table>
        <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Location') }}</th><th>{{ __('Type') }}</th><th>{{ __('Reason') }}</th></tr></thead>
        <tbody>
        @forelse ($summary['adjustments'] as $adjustment)
            <tr>
                <td>{{ $adjustment->reference_number }}</td>
                <td>{{ $adjustment->location?->name }}</td>
                <td>{{ $adjustment->type->label() }}</td>
                <td>{{ $adjustment->reason ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">{{ __('None') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>{{ __('Operational notes') }}</h2>
    <ul>
        @forelse ($summary['notes'] as $note)
            <li>{{ $note }}</li>
        @empty
            <li>{{ __('None') }}</li>
        @endforelse
    </ul>
</body>
</html>