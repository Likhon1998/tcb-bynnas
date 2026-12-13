<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Daily Summary — :label', ['label' => $summary['label']]) }}</title>
    <link href="https://fonts.bunny.net/css?family=noto-sans-bengali:400,500,600,700,800|plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    <style>
        :root {
            --brand: #05361e;
            --brand-mid: #0d5c34;
            --ink: #1e2b3a;
            --muted: #6a7b8d;
            --line: #d7e0da;
            --surface: #f4f7f5;
            --accent: #c40000;
        }
        body {
            font-family: "Noto Sans Bengali", "Plus Jakarta Sans", system-ui, sans-serif;
            color: var(--ink);
            margin: 0;
            padding: 28px;
            background: #fff;
        }
        .actions { margin-bottom: 18px; }
        .actions button {
            border: 1px solid var(--brand);
            background: var(--brand);
            color: #fff;
            border-radius: 8px;
            padding: 10px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        .sheet {
            max-width: 980px;
            margin: 0 auto;
            border: 1px solid var(--line);
            border-radius: 12px;
            overflow: hidden;
        }
        .letterhead {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            padding: 18px 20px;
            background: linear-gradient(135deg, var(--brand-mid), var(--brand));
            color: #fff;
        }
        .brand-name { font-size: 18px; font-weight: 800; }
        .brand-tag { margin-top: 3px; font-size: 12px; color: #d7ebe0; }
        .meta { text-align: right; font-size: 12px; color: #d7ebe0; }
        .meta strong { display: block; color: #fff; margin-bottom: 2px; }
        .body { padding: 20px; }
        .eyebrow {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
        }
        h1 { margin: 0; font-size: 24px; color: var(--brand); letter-spacing: -0.02em; }
        h2 {
            margin: 22px 0 10px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--brand);
            border-bottom: 1px solid var(--line);
            padding-bottom: 6px;
        }
        .muted { color: var(--muted); font-size: 13px; margin: 6px 0 0; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 18px 0; }
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-left: 3px solid var(--brand-mid);
            border-radius: 10px;
            padding: 12px 14px;
        }
        .label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        .value { margin-top: 6px; font-size: 18px; font-weight: 800; color: var(--brand); letter-spacing: -0.02em; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid var(--line); padding: 8px 10px; text-align: left; font-size: 12px; }
        th { background: var(--brand); color: #fff; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; }
        tbody tr:nth-child(even) td { background: #f8faf9; }
        .people { margin: 0; color: var(--ink); font-size: 13px; line-height: 1.5; }
        .note {
            margin-top: 18px;
            padding: 12px 14px;
            background: #fff8f8;
            border-left: 3px solid var(--accent);
            font-size: 12px;
            border-radius: 0 8px 8px 0;
        }
        .sign-block {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-top: 48px;
            page-break-inside: avoid;
        }
        .sign-item { text-align: center; }
        .sign-line {
            border-top: 1px solid #30415D;
            margin: 36px 12px 6px;
        }
        .sign-role { font-size: 13px; font-weight: 800; color: var(--brand); }
        .sign-hint { font-size: 11px; color: var(--muted); margin-top: 2px; }
        @media print {
            .actions { display: none; }
            body { padding: 0; }
            .sheet { border: 0; border-radius: 0; }
            @page { size: A4; margin: 12mm; }
        }
        @media (max-width: 900px) { .grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ $mode === 'pdf' ? __('Print / Save as PDF') : __('Print summary') }}</button>
    </div>

    <div class="sheet">
        <div class="letterhead">
            <div>
                <div class="brand-name">{{ config('app.name', 'TCB Inventory') }}</div>
                <div class="brand-tag">{{ __('Daily operations snapshot') }}</div>
            </div>
            <div class="meta">
                <strong>{{ __('Official summary') }}</strong>
                {{ $summary['label'] }}
            </div>
        </div>

        <div class="body">
            <p class="eyebrow">{{ __('Insights') }}</p>
            <h1>{{ __('Daily Business Summary') }}</h1>
            <p class="muted">{{ $summary['label'] }}</p>

            <div class="grid">
                <div class="card"><div class="label">{{ __('Shipments') }}</div><div class="value">{{ $summary['totals']['shipments'] }}</div></div>
                <div class="card"><div class="label">{{ __('Received') }}</div><div class="value">{{ number_format((float) $summary['totals']['products_received'], 3) }}</div></div>
                <div class="card"><div class="label">{{ __('Sales amount') }}</div><div class="value">{{ number_format((float) $summary['totals']['sales_amount'], 2) }}</div></div>
                <div class="card"><div class="label">{{ __("Today's expenses") }}</div><div class="value">{{ number_format((float) ($summary['totals']['expenses_amount'] ?? 0), 2) }}</div></div>
                <div class="card"><div class="label">{{ __('Net after expenses') }}</div><div class="value">{{ number_format((float) ($summary['totals']['sales_net'] ?? $summary['totals']['sales_amount']), 2) }}</div></div>
                <div class="card"><div class="label">{{ __('Qty sold') }}</div><div class="value">{{ number_format((float) $summary['totals']['quantity_sold'], 3) }}</div></div>
            </div>

            <h2>{{ __('Drivers') }}</h2>
            <p class="people">{{ $summary['drivers']->implode(', ') ?: '—' }}</p>
            <h2>{{ __('Vehicles') }}</h2>
            <p class="people">{{ $summary['vehicles']->implode(', ') ?: '—' }}</p>
            <h2>{{ __('Workers') }}</h2>
            <p class="people">{{ $summary['workers']->implode(', ') ?: '—' }}</p>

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

            <div class="note">
                {{ __('Compiled from shipments, sales, attendance, inventory and adjustments for the selected day.') }}
            </div>

            <div class="sign-block">
                <div class="sign-item">
                    <div class="sign-line"></div>
                    <div class="sign-role">{{ __('Prepared by') }}</div>
                    <div class="sign-hint">{{ __('Name & signature') }}</div>
                </div>
                <div class="sign-item">
                    <div class="sign-line"></div>
                    <div class="sign-role">{{ __('Checked by') }}</div>
                    <div class="sign-hint">{{ __('Name & signature') }}</div>
                </div>
                <div class="sign-item">
                    <div class="sign-line"></div>
                    <div class="sign-role">{{ __('Approved by') }}</div>
                    <div class="sign-hint">{{ __('Name & signature') }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
