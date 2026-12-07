@php
    $filters = $report['filters'];
    $isInventory = $report['type']->usesLiveStock();
@endphp

<x-layouts.app :title="$report['title']" :subtitle="__('Live report with filters, charts and exports')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Reports') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ $report['title'] }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">
                    {{ $report['description'] }}
                    @unless ($isInventory)
                        · {{ __('Period: :label', ['label' => __($report['range']->label)]) }}
                    @else
                        · {{ __('Live on-hand balances') }}
                    @endunless
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('reports.index') }}" variant="ghost">{{ __('All reports') }}</x-button>
                <x-button href="{{ route('reports.print', [$report['type']->value] + request()->query()) }}" variant="secondary" target="_blank"><x-icon name="printer" :size="16" /> {{ __('Print') }}</x-button>
                <x-button href="{{ route('reports.export.pdf', [$report['type']->value] + request()->query()) }}" variant="secondary" target="_blank"><x-icon name="file-text" :size="16" /> {{ __('Download PDF') }}</x-button>
                <x-button href="{{ route('reports.export.excel', [$report['type']->value] + request()->query()) }}" variant="secondary">{{ __('Excel') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('reports.show', $report['type']->value) }}" class="grid gap-3 lg:grid-cols-6" data-report-filters>
                @unless ($isInventory)
                    <x-form.select name="period" :label="__('Period')">
                        @foreach ($periods as $period)
                            <option value="{{ $period['value'] }}" @selected($filters['period'] === $period['value'])>{{ __($period['label']) }}</option>
                        @endforeach
                    </x-form.select>
                    <div data-custom-dates @class(['contents', 'hidden' => $filters['period'] !== 'custom'])>
                        <div>
                            <label class="ui-label">{{ __('From') }}</label>
                            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input">
                        </div>
                        <div>
                            <label class="ui-label">{{ __('To') }}</label>
                            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input">
                        </div>
                    </div>
                @endunless
                <x-form.select name="location_id" :label="__('Location')">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) $filters['location_id'] === (string) $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="product_id" :label="__('Product')">
                    <option value="">{{ __('All products') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((string) $filters['product_id'] === (string) $product->id)>{{ $product->name }}</option>
                    @endforeach
                </x-form.select>
                <div>
                    <label class="ui-label">{{ __('Search') }}</label>
                    <input type="search" name="search" value="{{ $filters['search'] }}" class="ui-input" placeholder="{{ __('Reference, name...') }}">
                </div>
                <div class="flex items-end gap-2 lg:col-span-6">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Apply') }}</x-button>
                    <x-button href="{{ route('reports.show', $report['type']->value) }}" variant="ghost">{{ __('Reset') }}</x-button>
                </div>
            </form>
        </x-card>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($report['summary'] as $key => $value)
                <div class="stat-card stat-card-mint">
                    <p class="text-sm font-bold opacity-80">{{ __(str_replace('_', ' ', ucfirst($key))) }}</p>
                    <p class="mt-2 text-2xl font-extrabold">{{ is_numeric($value) ? $value : $value }}</p>
                </div>
            @endforeach
        </div>

        @if ($report['chart'])
            <x-card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Chart') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('Built from the filtered result set') }}</p>
                    </div>
                </x-slot:header>
                <div class="h-72" data-report-chart data-chart-payload='@json($report['chart'])'>
                    <canvas></canvas>
                </div>
            </x-card>
        @endif

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Report data') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __(':count rows', ['count' => count($report['rows'])]) }}</p>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto table-stack">
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        @foreach ($report['columns'] as $column)
                            <x-table.th>{{ __($column) }}</x-table.th>
                        @endforeach
                    </x-slot:head>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <x-table.td>{{ $cell ?? '—' }}</x-table.td>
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