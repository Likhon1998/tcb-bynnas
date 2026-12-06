@php
    $appName = config('app.name', 'TCB Inventory');
    $logoPath = public_path('images/bynnas-tcb-logo.png');
    $markPath = public_path('images/bynnas-tcb-mark.png');
    $logoSrc = is_file($logoPath) ? $logoPath : (is_file($markPath) ? $markPath : null);
    $generatedAt = now()->format('d M Y, H:i');
    $periodLabel = $report['type']->usesLiveStock()
        ? __('Live on-hand balances')
        : __($report['range']->label);
    $filterBits = [];
    if (! empty($report['filters']['location_id'])) {
        $filterBits[] = __('Location').': '.($locationName ?? '#'.$report['filters']['location_id']);
    }
    if (! empty($report['filters']['product_id'])) {
        $filterBits[] = __('Product').': '.($productName ?? '#'.$report['filters']['product_id']);
    }
    if (! empty($report['filters']['search'])) {
        $filterBits[] = __('Search').': '.$report['filters']['search'];
    }
    $colCount = max(count($report['columns']), 1);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body {
            font-family: notosansbengali, dejavusans, sans-serif;
            color: #1f2a24;
            font-size: 9pt;
            line-height: 1.35;
        }
        .brand-bar {
            background: #00471B;
            color: #ffffff;
            padding: 10px 14px;
            border-radius: 6px;
        }
        .brand-table { width: 100%; border-collapse: collapse; }
        .brand-table td { vertical-align: middle; color: #ffffff; }
        .brand-name {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.02em;
        }
        .brand-tag {
            font-size: 8pt;
            color: #d7ebe0;
            margin-top: 2px;
        }
        .meta {
            text-align: right;
            font-size: 8pt;
            color: #d7ebe0;
        }
        .meta strong {
            display: block;
            color: #ffffff;
            font-size: 9pt;
            margin-bottom: 2px;
        }
        .title-block {
            margin-top: 14px;
            margin-bottom: 10px;
            border-bottom: 2px solid #00471B;
            padding-bottom: 8px;
        }
        .eyebrow {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #C40000;
            margin: 0 0 3px;
        }
        h1 {
            margin: 0;
            font-size: 16pt;
            color: #00471B;
            font-weight: bold;
        }
        .subtitle {
            margin: 4px 0 0;
            color: #30415D;
            font-size: 8.5pt;
        }
        .summary {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            margin: 4px 0 10px;
        }
        .summary td {
            width: 25%;
            background: #f3f8f5;
            border: 1px solid #d7e3db;
            border-radius: 5px;
            padding: 8px 9px;
            vertical-align: top;
        }
        .summary .label {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7c90;
        }
        .summary .value {
            margin-top: 3px;
            font-size: 11pt;
            font-weight: bold;
            color: #00471B;
        }
        .section-head {
            margin: 8px 0 6px;
            font-size: 10pt;
            font-weight: bold;
            color: #00471B;
        }
        .data {
            width: 100%;
            border-collapse: collapse;
        }
        .data th {
            background: #00471B;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 7px 6px;
            border: 1px solid #003816;
            text-align: left;
        }
        .data td {
            border: 1px solid #d7e3db;
            padding: 6px;
            font-size: 8pt;
            vertical-align: top;
        }
        .data tr:nth-child(even) td {
            background: #f7faf8;
        }
        .empty {
            text-align: center;
            color: #6b7c90;
            padding: 18px 8px !important;
            font-weight: bold;
        }
        .filters {
            margin-top: 4px;
            font-size: 8pt;
            color: #30415D;
        }
        .note {
            margin-top: 12px;
            padding: 8px 10px;
            background: #fff8f8;
            border-left: 3px solid #C40000;
            font-size: 7.5pt;
            color: #30415D;
        }
        .logo {
            width: 42px;
            height: auto;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="brand-bar">
        <table class="brand-table">
            <tr>
                <td width="62%">
                    <table class="brand-table">
                        <tr>
                            @if ($logoSrc)
                                <td width="52" style="width:52px;">
                                    <img class="logo" src="{{ $logoSrc }}" alt="{{ $appName }}">
                                </td>
                            @endif
                            <td>
                                <div class="brand-name">{{ $appName }}</div>
                                <div class="brand-tag">{{ __('Operational inventory reporting') }}</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td width="38%" class="meta">
                    <strong>{{ __('Official report') }}</strong>
                    {{ __('Generated :datetime', ['datetime' => $generatedAt]) }}
                </td>
            </tr>
        </table>
    </div>

    <div class="title-block">
        <div class="eyebrow">{{ __('Reports') }}</div>
        <h1>{{ $report['title'] }}</h1>
        <p class="subtitle">
            {{ $report['description'] }}
            · {{ $periodLabel }}
        </p>
        @if ($filterBits)
            <div class="filters">{{ implode(' · ', $filterBits) }}</div>
        @endif
    </div>

    @if (! empty($report['summary']))
        @php
            $summaryItems = collect($report['summary'])->map(fn ($value, $key) => [
                'label' => __(str_replace('_', ' ', ucfirst($key))),
                'value' => $value,
            ])->values();
            $chunks = $summaryItems->chunk(4);
        @endphp
        @foreach ($chunks as $chunk)
            <table class="summary">
                <tr>
                    @foreach ($chunk as $item)
                        <td>
                            <div class="label">{{ $item['label'] }}</div>
                            <div class="value">{{ $item['value'] }}</div>
                        </td>
                    @endforeach
                    @for ($i = $chunk->count(); $i < 4; $i++)
                        <td style="background:transparent;border:none;"></td>
                    @endfor
                </tr>
            </table>
        @endforeach
    @endif

    <div class="section-head">{{ __('Report data') }} · {{ __(':count rows', ['count' => count($report['rows'])]) }}</div>

    <table class="data">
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
                <tr>
                    <td class="empty" colspan="{{ $colCount }}">{{ __('No records for this filter set.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        {{ __('Every report reads live inventory and operations data. No profit or loss is calculated.') }}
    </div>
</body>
</html>
