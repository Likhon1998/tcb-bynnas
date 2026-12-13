@php
    $filters = $report['filters'];
    $isInventory = $report['type']->usesLiveStock();
    $summaryItems = collect($report['summary'])->map(fn ($value, $key) => [
        'key' => $key,
        'label' => __(str_replace('_', ' ', ucfirst($key))),
        'value' => $value,
    ])->values();
    $hasChart = ! empty($report['chart']['labels']);
    $chartPayload = $hasChart ? \App\Support\ReportDisplay::chart($report['chart']) : null;
@endphp

<x-layouts.app :title="$report['title']" :subtitle="$report['description']">
    <div class="page-stack report-suite">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Reports') }}</p>
                <h1>{{ $report['title'] }}</h1>
                <p>
                    @unless ($isInventory)
                        {{ __('Date range') }}: {{ $report['range']->displayRange() }}
                    @else
                        {{ __('Live on-hand balances') }}
                    @endunless
                </p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('reports.print', [$report['type']->value] + request()->query()) }}" variant="secondary" size="sm" target="_blank"><x-icon name="printer" :size="14" /> {{ __('Print') }}</x-button>
                <x-button href="{{ route('reports.export.pdf', [$report['type']->value] + request()->query()) }}" variant="secondary" size="sm" target="_blank"><x-icon name="file-text" :size="14" /> {{ __('PDF') }}</x-button>
                <x-button href="{{ route('reports.export.excel', [$report['type']->value] + request()->query()) }}" variant="secondary" size="sm">{{ __('Excel') }}</x-button>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.show', $report['type']->value) }}" class="filter-bar filter-bar-dense report-filters" data-report-filters>
            @unless ($isInventory)
                <x-form.select name="period" class="!min-h-8" title="{{ __('Period') }}">
                    @foreach ($periods as $period)
                        <option value="{{ $period['value'] }}" @selected($filters['period'] === $period['value'])>{{ __($period['label']) }}</option>
                    @endforeach
                </x-form.select>
                <div class="report-date-range" title="{{ __('Date range') }}">
                    <input
                        type="date"
                        name="date_from"
                        value="{{ $filters['date_from'] ?: $report['range']->from }}"
                        class="ui-input report-date-input"
                        aria-label="{{ __('From') }}"
                        title="{{ __('From') }}"
                    >
                    <span class="report-date-sep" aria-hidden="true">–</span>
                    <input
                        type="date"
                        name="date_to"
                        value="{{ $filters['date_to'] ?: $report['range']->to }}"
                        class="ui-input report-date-input"
                        aria-label="{{ __('To') }}"
                        title="{{ __('To') }}"
                    >
                </div>
            @endunless
            @if ($report['type']->usesLocationFilter())
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) $filters['location_id'] === (string) $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
            @endif
            @if ($report['type']->usesProductFilter())
                <x-form.select name="product_id" class="!min-h-8">
                    <option value="">{{ __('All products') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((string) $filters['product_id'] === (string) $product->id)>{{ $product->name }}</option>
                    @endforeach
                </x-form.select>
            @endif
            @if ($report['type']->usesSearchFilter())
                <input type="search" name="search" value="{{ $filters['search'] }}" class="ui-input !min-h-8" placeholder="{{ __('Reference, name...') }}">
            @endif
        </form>

        @if ($summaryItems->isNotEmpty())
            <div class="report-kpi-grid" data-count="{{ $summaryItems->count() }}">
                @foreach ($summaryItems as $item)
                    <article class="report-kpi">
                        <p class="report-kpi-label">{{ $item['label'] }}</p>
                        <p class="report-kpi-value">{{ $item['value'] }}</p>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($hasChart)
            <x-card class="report-chart-card" :padding="false">
                <div class="report-chart-frame" data-report-chart data-chart-payload='@json($chartPayload)'>
                    <canvas></canvas>
                </div>
            </x-card>
        @endif

        <x-card :padding="false" class="report-table-card">
            <x-slot:header>
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="text-[15px] font-extrabold tracking-tight text-ink">{{ __('Details') }}</h2>
                    <p class="text-[11px] font-semibold text-ink-muted">{{ __(':count rows', ['count' => count($report['rows'])]) }}</p>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto table-stack report-table-wrap">
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        @foreach ($report['columns'] as $column)
                            <x-table.th>{{ __($column) }}</x-table.th>
                        @endforeach
                    </x-slot:head>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($row as $index => $cell)
                                <x-table.td>{{ \App\Support\ReportDisplay::cell($cell, $report['columns'][$index] ?? null) }}</x-table.td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <x-table.td colspan="{{ count($report['columns']) }}" class="text-ink-muted">{{ __('No records for this filter set.') }}</x-table.td>
                        </tr>
                    @endforelse
                </x-table.index>
            </div>
        </x-card>
    </div>
</x-layouts.app>
