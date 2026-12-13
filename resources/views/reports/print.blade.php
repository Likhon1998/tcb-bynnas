@php
    $appName = config('app.name', 'TCB Inventory');
    $generatedAt = now()->translatedFormat('d M Y, H:i');
    $dateRangeLabel = $report['type']->usesLiveStock()
        ? __('Live on-hand balances')
        : $report['range']->displayRange();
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
            --brand: #05361e;
            --brand-mid: #0d5c34;
            --ink: #1e2b3a;
            --muted: #6a7b8d;
            --line: #d7e0da;
            --surface: #f4f7f5;
            --accent: #c40000;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px;
            color: var(--ink);
            font-family: "Noto Sans Bengali", "Plus Jakarta Sans", system-ui, sans-serif;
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
        .brand-name { font-size: 18px; font-weight: 800; letter-spacing: -0.02em; }
        .brand-tag { margin-top: 3px; font-size: 12px; color: #d7ebe0; }
        .meta { text-align: right; font-size: 12px; color: #d7ebe0; }
        .meta strong { display: block; color: #fff; margin-bottom: 2px; font-size: 13px; }
        .body { padding: 20px; }
        .title-block {
            padding-bottom: 14px;
            border-bottom: 2px solid var(--brand);
        }
        .eyebrow {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
        }
        h1 { margin: 0; font-size: 24px; color: var(--brand); letter-spacing: -0.02em; }
        .subtitle { margin: 6px 0 0; color: var(--muted); font-size: 13px; }
        .date-range {
            margin: 8px 0 0;
            font-size: 14px;
            font-weight: 800;
            color: var(--brand);
        }
        .summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin: 18px 0;
        }
        .pill {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 12px 14px;
            border-left: 3px solid var(--brand-mid);
        }
        .pill .label {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
        }
        .pill .value {
            margin-top: 6px;
            font-size: 18px;
            font-weight: 800;
            color: var(--brand);
            letter-spacing: -0.02em;
        }
        .section-head {
            margin: 8px 0 10px;
            font-size: 13px;
            font-weight: 800;
            color: var(--brand);
            letter-spacing: 0.02em;
            text-transform: uppercase;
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
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        tbody tr:nth-child(even) td { background: #f8faf9; }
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
        @media (max-width: 900px) {
            .summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">{{ __('Print report') }}</button>
    </div>

    <div class="sheet">
        <div class="letterhead">
            <div>
                <div class="brand-name">{{ $appName }}</div>
                <div class="brand-tag">{{ __('Operational inventory reporting') }}</div>
            </div>
            <div class="meta">
                <strong>{{ __('Official report') }}</strong>
                {{ __('Generated :datetime', ['datetime' => $generatedAt]) }}
            </div>
        </div>

        <div class="body">
            <div class="title-block">
                <p class="eyebrow">{{ __('Reports') }}</p>
                <h1>{{ $report['title'] }}</h1>
                <p class="subtitle">{{ $report['description'] }}</p>
                <p class="date-range">
                    @if ($report['type']->usesLiveStock())
                        {{ $dateRangeLabel }}
                    @else
                        {{ __('Date range') }}: {{ $dateRangeLabel }}
                    @endif
                </p>
            </div>

            <div class="summary">
                @foreach ($report['summary'] as $key => $value)
                    <div class="pill">
                        <div class="label">{{ __(str_replace('_', ' ', ucfirst($key))) }}</div>
                        <div class="value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>

            <div class="section-head">{{ __('Details') }} · {{ __(':count rows', ['count' => count($report['rows'])]) }}</div>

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
                            @foreach ($row as $index => $cell)
                                <td>{{ \App\Support\ReportDisplay::cell($cell, $report['columns'][$index] ?? null) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['columns']) }}">{{ __('No records for this filter set.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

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
