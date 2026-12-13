@php
    $appName = config('app.name', 'TCB Inventory');
    $logoPath = public_path('images/bynnas-tcb-logo.png');
    $markPath = public_path('images/bynnas-tcb-mark.png');
    $logoSrc = is_file($logoPath) ? $logoPath : (is_file($markPath) ? $markPath : null);
    $generatedAt = now()->translatedFormat('d M Y, H:i');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Daily Business Summary') }}</title>
    <style>
        body { font-family: notosansbengali, dejavusans, sans-serif; color: #1f2a24; font-size: 9pt; }
        .brand-bar { background: #05361e; color: #fff; padding: 12px 14px; border-radius: 6px; }
        .brand-table { width: 100%; border-collapse: collapse; }
        .brand-table td { vertical-align: middle; color: #fff; }
        .brand-name { font-size: 14pt; font-weight: bold; }
        .brand-tag { font-size: 8pt; color: #d7ebe0; margin-top: 2px; }
        .meta { text-align: right; font-size: 8pt; color: #d7ebe0; }
        .meta strong { display: block; color: #fff; font-size: 9pt; margin-bottom: 2px; }
        .title-block { margin-top: 14px; margin-bottom: 10px; border-bottom: 2px solid #05361e; padding-bottom: 8px; }
        .eyebrow { font-size: 7.5pt; font-weight: bold; letter-spacing: 0.12em; text-transform: uppercase; color: #C40000; margin: 0 0 3px; }
        h1 { margin: 0; font-size: 16pt; color: #05361e; font-weight: bold; }
        .subtitle { margin: 4px 0 0; color: #4a5b6e; font-size: 8.5pt; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 4px 0 10px; }
        .summary td { width: 25%; background: #f4f7f5; border: 1px solid #d7e0da; border-radius: 5px; padding: 8px 9px; vertical-align: top; }
        .summary .label { font-size: 7pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; color: #6a7b8d; }
        .summary .value { margin-top: 3px; font-size: 11pt; font-weight: bold; color: #05361e; }
        h2 { margin: 14px 0 6px; font-size: 9pt; color: #05361e; text-transform: uppercase; letter-spacing: 0.04em; }
        .plain { margin: 0 0 8px; font-size: 8.5pt; color: #1e2b3a; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .data th { background: #05361e; color: #fff; font-size: 7.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.04em; padding: 7px 6px; border: 1px solid #032810; text-align: left; }
        .data td { border: 1px solid #d7e3db; padding: 6px; font-size: 8pt; vertical-align: top; }
        .data tr:nth-child(even) td { background: #f7faf8; }
        .logo { width: 42px; height: auto; margin-right: 10px; }
        .note { margin-top: 12px; padding: 8px 10px; background: #fff8f8; border-left: 3px solid #C40000; font-size: 7.5pt; color: #30415D; }
        ul { margin: 0; padding-left: 16px; font-size: 8.5pt; }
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
                                <td width="52" style="width:52px;"><img class="logo" src="{{ $logoSrc }}" alt="{{ $appName }}"></td>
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
        <h1>{{ __('Daily Business Summary') }}</h1>
        <p class="subtitle">{{ $summary['label'] }}</p>
    </div>

    <table class="summary">
        <tr>
            <td><div class="label">{{ __('Shipments') }}</div><div class="value">{{ $summary['totals']['shipments'] }}</div></td>
            <td><div class="label">{{ __('Received') }}</div><div class="value">{{ number_format((float) $summary['totals']['products_received'], 3) }}</div></td>
            <td><div class="label">{{ __('Sales amount') }}</div><div class="value">{{ number_format((float) $summary['totals']['sales_amount'], 2) }}</div></td>
            <td><div class="label">{{ __('Qty sold') }}</div><div class="value">{{ number_format((float) $summary['totals']['quantity_sold'], 3) }}</div></td>
        </tr>
    </table>

    <h2>{{ __('Drivers') }}</h2>
    <p class="plain">{{ $summary['drivers']->implode(', ') ?: '—' }}</p>
    <h2>{{ __('Vehicles') }}</h2>
    <p class="plain">{{ $summary['vehicles']->implode(', ') ?: '—' }}</p>
    <h2>{{ __('Workers') }}</h2>
    <p class="plain">{{ $summary['workers']->implode(', ') ?: '—' }}</p>

    <h2>{{ __('Location-wise receiving') }}</h2>
    <table class="data">
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Shipments') }}</th></tr></thead>
        <tbody>
            @forelse ($summary['receiving_by_location'] as $row)
                <tr><td>{{ $row['location'] }}</td><td>{{ $row['quantity'] }}</td><td>{{ $row['shipments'] }}</td></tr>
            @empty
                <tr><td colspan="3">{{ __('None') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ __('Location-wise sales') }}</h2>
    <table class="data">
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Txns') }}</th></tr></thead>
        <tbody>
            @forelse ($summary['sales_by_location'] as $row)
                <tr><td>{{ $row['location'] }}</td><td>{{ $row['amount'] }}</td><td>{{ $row['quantity'] }}</td><td>{{ $row['transactions'] }}</td></tr>
            @empty
                <tr><td colspan="4">{{ __('None') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ __('Distributions') }}</h2>
    <table class="data">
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
    <table class="data">
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Stock') }}</th></tr></thead>
        <tbody>
            @forelse ($summary['remaining_inventory'] as $row)
                <tr><td>{{ $row->location }}</td><td>{{ $row->stock }}</td></tr>
            @empty
                <tr><td colspan="2">{{ __('None') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ __('Stock adjustments') }}</h2>
    <table class="data">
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

    <div class="note">
        {{ __('Every report reads live inventory and operations data. No profit or loss is calculated.') }}
    </div>
</body>
</html>
