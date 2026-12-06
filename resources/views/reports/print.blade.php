@php
    $appName = config('app.name', 'TCB Inventory');
    $generatedAt = now()->format('d M Y, H:i');
    $periodLabel = $report['type']->usesLiveStock()
        ? __('Live on-hand balances')
        : __($report['range']->label);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <link href="https://fonts.bunny.net/css?family=noto-sans-bengali:400,500,600,700,800|plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />
    <style>
        :root {
            --brand: #00471B;
            --ink: #1f2a24;
            --muted: #6b7c90;
            --line: #d7e3db;
            --surface: #f3f8f5;
            --accent: #C40000;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px;
            color: var(--ink);
            font-family: "Noto Sans Bengali", "Plus Jakarta Sans", system-ui, sans-serif;
            background: #fff;
        }
        .actions { margin-bottom: 16px; }
        .actions button {
            border: 0;
            background: var(--brand);
            color: #fff;
            border-radius: 999px;
            padding: 10px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        .brand-bar {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            background: var(--brand);
            color: #fff;
            border-radius: 12px;
            padding: 14px 16px;
        }
        .brand-name { font-size: 18px; font-weight: 800; }
        .brand-tag { margin-top: 2px; font-size: 12px; color: #d7ebe0; }
        .meta { text-align: right; font-size: 12px; color: #d7ebe0; }
        .meta strong { display: block; color: #fff; margin-bottom: 2px; }
        .title-block {
            margin-top: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--brand);
        }
        .eyebrow {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent);
        }
        h1 { margin: 0; font-size: 24px; color: var(--brand); }
        .subtitle { margin: 6px 0 0; color: #30415D; font-size: 13px; }
        .summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin: 16px 0;
        }
        .pill {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 12px;
        }
        .pill .label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
        }
        .pill .value {
            margin-top: 6px;
            font-size: 18px;
            font-weight: 800;
            color: var(--brand);
        }
        .section-head {
            margin: 8px 0 10px;
            font-size: 14px;
            font-weight: 800;
            color: var(--brand);
        }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            border: 1px solid var(--line);
            padding: 9px 10px;
            text-align: left;
            font-size: 12px;
        }
        th {
            background: var(--brand);
            color: #fff;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        tbody tr:nth-child(even) td { background: #f7faf8; }
        .note {
            margin-top: 16px;
            padding: 12px 14px;
            background: #fff8f8;
            border-left: 3px solid var(--accent);
            font-size: 12px;
            color: #30415D;
        }
        @media print {
            .actions { display: none; }
            body { padding: 0; }
        }
        @media (max-width: 900px) {
            .summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ __('Print report') }}</button>
    </div>

    <div class="brand-bar">
        <div>
            <div class="brand-name">{{ $appName }}</div>
            <div class="brand-tag">{{ __('Operational inventory reporting') }}</div>
        </div>
        <div class="meta">
            <strong>{{ __('Official report') }}</strong>
            {{ __('Generated :datetime', ['datetime' => $generatedAt]) }}
        </div>
    </div>

    <div class="title-block">
        <p class="eyebrow">{{ __('Reports') }}</p>
        <h1>{{ $report['title'] }}</h1>
        <p class="subtitle">{{ $report['description'] }} · {{ $periodLabel }}</p>
    </div>

    <div class="summary">
        @foreach ($report['summary'] as $key => $value)
            <div class="pill">
                <div class="label">{{ __(str_replace('_', ' ', ucfirst($key))) }}</div>
                <div class="value">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="section-head">{{ __('Report data') }} · {{ __(':count rows', ['count' => count($report['rows'])]) }}</div>

    <table>
        <thead>
            <tr>
                @foreach ($report['columns'] as $column)
                    <th>{{ __($column) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell ?? '—' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}">{{ __('No records for this filter set.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        {{ __('Every report reads live inventory and operations data. No profit or loss is calculated.') }}
    </div>
</body>
</html>
