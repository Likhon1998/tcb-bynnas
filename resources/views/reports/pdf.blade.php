@php
    $generatedAt = now()->translatedFormat('d M Y, H:i');
    $dateRangeLabel = $report['type']->usesLiveStock()
        ? __('Live on-hand balances')
        : $report['range']->displayRange();
    $filterBits = [];
    if (! $report['type']->usesLiveStock()) {
        $filterBits[] = __('Date range').': '.$dateRangeLabel;
    }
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
    $rows = collect($report['rows']);
    $maxRows = 28;
    $visibleRows = $rows->take($maxRows);
    $hiddenCount = max($rows->count() - $visibleRows->count(), 0);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    @include('pdf._styles')
</head>
<body>
    @include('pdf._header', ['generatedAt' => $generatedAt])

    <div class="title-block">
        <div class="eyebrow">{{ __('Reports') }}</div>
        <h1>{{ $report['title'] }}</h1>
        <p class="subtitle">{{ $report['description'] }}</p>
        @if ($report['type']->usesLiveStock())
            <div class="date-range">{{ $dateRangeLabel }}</div>
        @else
            <div class="date-range">{{ __('Date range') }}: {{ $dateRangeLabel }}</div>
        @endif
        @if (count($filterBits) > 1)
            <div class="filters">{{ implode(' · ', array_slice($filterBits, 1)) }}</div>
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

    <div class="section-head">{{ __('Details') }} · {{ __(':count rows', ['count' => $rows->count()]) }}</div>

    <table class="data">
        <thead>
            <tr>
                @foreach ($report['columns'] as $column)
                    <th>{{ __($column) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($visibleRows as $row)
                <tr>
                    @foreach ($row as $index => $cell)
                        <td>{{ \App\Support\ReportDisplay::cell($cell, $report['columns'][$index] ?? null) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ $colCount }}">{{ __('No records for this filter set.') }}</td>
                </tr>
            @endforelse
            @if ($hiddenCount > 0)
                <tr>
                    <td class="empty" colspan="{{ $colCount }}">
                        {{ __('Showing first :shown of :total rows for one-page print.', [
                            'shown' => $visibleRows->count(),
                            'total' => $rows->count(),
                        ]) }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    @include('pdf._signatures')
</body>
</html>
