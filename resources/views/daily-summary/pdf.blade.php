@php
    $generatedAt = now()->translatedFormat('d M Y, H:i');
    $drivers = $summary['drivers']->filter()->values();
    $vehicles = $summary['vehicles']->filter()->values();
    $workers = $summary['workers']->filter()->values();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Daily Business Summary') }}</title>
    @include('pdf._styles')
</head>
<body>
    @include('pdf._header', ['generatedAt' => $generatedAt])

    <div class="title-block">
        <div class="eyebrow">{{ __('Reports') }}</div>
        <h1>{{ __('Daily Business Summary') }}</h1>
        <p class="subtitle">{{ $summary['label'] }}</p>
    </div>

    <table class="summary">
        <tr>
            <td><div class="label">{{ __('Shipments') }}</div><div class="value">{{ $summary['totals']['shipments'] }}</div></td>
            <td><div class="label">{{ __('Received') }}</div><div class="value">{{ number_format((float) $summary['totals']['products_received'], 3) }}</div></td>
            <td><div class="label">{{ __('Sales amount') }}</div><div class="value">৳ {{ number_format((float) $summary['totals']['sales_amount'], 2) }}</div></td>
            <td><div class="label">{{ __('Qty sold') }}</div><div class="value">{{ number_format((float) $summary['totals']['quantity_sold'], 3) }}</div></td>
        </tr>
        <tr>
            <td><div class="label">{{ __("Today's expenses") }}</div><div class="value">৳ {{ number_format((float) ($summary['totals']['expenses_amount'] ?? 0), 2) }}</div></td>
            <td><div class="label">{{ __('Net after expenses') }}</div><div class="value">৳ {{ number_format((float) ($summary['totals']['sales_net'] ?? $summary['totals']['sales_amount']), 2) }}</div></td>
            <td colspan="2" style="background:transparent;border:none;"></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>{{ __('Drivers') }}</th>
                <th>{{ __('Vehicles') }}</th>
                <th>{{ __('Workers') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $drivers->isNotEmpty() ? $drivers->implode(', ') : '—' }}</td>
                <td>{{ $vehicles->isNotEmpty() ? $vehicles->implode(', ') : '—' }}</td>
                <td>{{ $workers->isNotEmpty() ? $workers->implode(', ') : '—' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="two-col">
        <tr>
            <td>
                <div class="section-head">{{ __('Location-wise receiving') }}</div>
                <table class="data">
                    <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Shipments') }}</th></tr></thead>
                    <tbody>
                        @forelse ($summary['receiving_by_location'] as $row)
                            <tr><td>{{ $row['location'] }}</td><td>{{ $row['quantity'] }}</td><td>{{ $row['shipments'] }}</td></tr>
                        @empty
                            <tr><td class="empty" colspan="3">{{ __('None') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td>
                <div class="section-head">{{ __('Location-wise sales') }}</div>
                <table class="data">
                    <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Txns') }}</th></tr></thead>
                    <tbody>
                        @forelse ($summary['sales_by_location'] as $row)
                            <tr>
                                <td>{{ $row['location'] }}</td>
                                <td>{{ $row['amount'] }}</td>
                                <td>{{ $row['quantity'] }}</td>
                                <td>{{ $row['transactions'] }}</td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="4">{{ __('None') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <table class="two-col">
        <tr>
            <td>
                <div class="section-head">{{ __('Remaining inventory') }}</div>
                <table class="data">
                    <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Stock') }}</th></tr></thead>
                    <tbody>
                        @forelse ($summary['remaining_inventory'] as $row)
                            <tr><td>{{ $row->location }}</td><td>{{ $row->stock }}</td></tr>
                        @empty
                            <tr><td class="empty" colspan="2">{{ __('None') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td>
                <div class="section-head">{{ __('Distributions') }}</div>
                <table class="data">
                    <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Location') }}</th><th>{{ __('Qty') }}</th></tr></thead>
                    <tbody>
                        @forelse ($summary['distributions']->take(6) as $distribution)
                            <tr>
                                <td>{{ $distribution->reference_number }}</td>
                                <td>{{ $distribution->location?->name }}</td>
                                <td>{{ number_format((float) $distribution->items->sum('quantity'), 3) }}</td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="3">{{ __('None') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-head">{{ __('Stock adjustments') }}</div>
    <table class="data">
        <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Location') }}</th><th>{{ __('Type') }}</th><th>{{ __('Reason') }}</th></tr></thead>
        <tbody>
            @forelse ($summary['adjustments']->take(6) as $adjustment)
                <tr>
                    <td>{{ $adjustment->reference_number }}</td>
                    <td>{{ $adjustment->location?->name }}</td>
                    <td>{{ $adjustment->type->label() }}</td>
                    <td>{{ $adjustment->reason ?: '—' }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="4">{{ __('None') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($summary['notes']->isNotEmpty())
        <div class="section-head">{{ __('Operational notes') }}</div>
        <ul>
            @foreach ($summary['notes']->take(4) as $note)
                <li>{{ $note }}</li>
            @endforeach
        </ul>
    @endif

    @include('pdf._signatures')
</body>
</html>
