@php
    $todaysSalesAmount = (float) $cards['todays_sales'];
    $todaysExpensesAmount = (float) ($cards['todays_expenses'] ?? 0);
    $todaysSalesNet = (float) ($cards['todays_sales_net'] ?? ($todaysSalesAmount - $todaysExpensesAmount));
    $todaysSalesCount = (int) ($cards['todays_sales_count'] ?? 0);
    $todaysSoldQty = (float) $cards['todays_sold_quantity'];
    $salesTodayUrl = route('sales.index', [
        'date_from' => $dashboard['date'],
        'date_to' => $dashboard['date'],
        'transaction_type' => 'sale',
    ]);

    $heroCards = [
        [
            'label' => __("Today's net after expenses"),
            'value' => '৳ '.number_format($todaysSalesNet, 2),
            'icon' => 'badge-dollar-sign',
            'tone' => 'green',
            'delta' => $cards['sales_delta']['label'] ?? '0',
            'up' => $cards['sales_delta']['up'] ?? true,
            'wave' => '#63b483',
            'href' => $salesTodayUrl,
            'meta' => __('Sales ৳ :sales − Expenses ৳ :expenses', [
                'sales' => number_format($todaysSalesAmount, 2),
                'expenses' => number_format($todaysExpensesAmount, 2),
            ]),
            'featured' => true,
        ],
        [
            'label' => __("Today's shipments"),
            'value' => $cards['todays_shipments'],
            'icon' => 'truck',
            'tone' => 'blue',
            'delta' => $cards['shipments_delta']['label'] ?? '0',
            'up' => $cards['shipments_delta']['up'] ?? true,
            'wave' => '#9ed1af',
            'href' => route('shipments.index', ['date_from' => $dashboard['date'], 'date_to' => $dashboard['date']]),
        ],
        [
            'label' => __('Stock'),
            'value' => number_format((float) $cards['total_available_stock'], 0),
            'icon' => 'package',
            'tone' => 'purple',
            'delta' => $cards['stock_delta']['label'] ?? '0',
            'up' => $cards['stock_delta']['up'] ?? true,
            'wave' => '#f5b5b5',
            'href' => route('inventory.index'),
        ],
        [
            'label' => __('Low stock'),
            'value' => $cards['low_stock_products'],
            'icon' => 'triangle-alert',
            'tone' => 'teal',
            'delta' => (string) $cards['low_stock_products'],
            'up' => ((int) $cards['low_stock_products']) === 0,
            'wave' => '#c5ced9',
            'href' => route('inventory.low-stock'),
        ],
    ];

    $locationTones = ['blue', 'green', 'purple', 'teal', 'amber'];
    $summaryRows = [
        [__('Date'), \Carbon\Carbon::parse($dashboard['date'])->translatedFormat('d M Y'), 'calendar-check', 'blue'],
        [__('Shipments'), $cards['todays_shipments'], 'truck', 'green'],
        [__('Received'), number_format((float) $cards['todays_received_quantity'], 0), 'package', 'purple'],
        [__('Sold qty'), number_format($todaysSoldQty, 3), 'shopping-cart', 'teal'],
        [__('Sold amount'), '৳ '.number_format($todaysSalesAmount, 2), 'badge-dollar-sign', 'green'],
        [__("Today's expenses"), '৳ '.number_format($todaysExpensesAmount, 2), 'wallet', 'coral'],
        [__('Net after expenses'), '৳ '.number_format($todaysSalesNet, 2), 'badge-dollar-sign', 'green'],
        [__('Low stock'), $cards['low_stock_products'], 'triangle-alert', 'coral'],
    ];
@endphp

<x-layouts.app :title="__('Dashboard')" :subtitle="__('Live operations across all locations')">
    <div class="space-y-2.5">
        <div class="leading-tight">
            <p class="brand-wordmark text-[10px] font-bold uppercase tracking-[0.08em]">
                <span class="brand-wordmark-green">BYNNAS</span>
                <span class="brand-wordmark-red"> TCB</span>
                <span class="brand-wordmark-steel"> {{ __('Business Manager') }}</span>
            </p>
            <h1 class="text-[16px] font-bold tracking-tight text-ink">{{ __('Dashboard') }}</h1>
            <p class="text-[11px] font-medium text-ink-muted">{{ __('Live operations across all locations') }}</p>
        </div>

        @foreach (($dashboard['alerts'] ?? []) as $alert)
            <x-alert :type="$alert['type']">
                <strong class="font-extrabold">{{ $alert['title'] }}</strong>
                <span class="mx-1">·</span>
                {{ $alert['body'] }}
                <a href="{{ $alert['url'] }}" class="ml-1 font-extrabold underline">{{ __('Open') }}</a>
            </x-alert>
        @endforeach

        <section class="dash-sales-today" aria-label="{{ __("Today's net after expenses") }}">
            <div class="dash-sales-today-main">
                <p class="dash-sales-today-kicker">{{ __('Today') }} · {{ \Carbon\Carbon::parse($dashboard['date'])->translatedFormat('d M Y') }}</p>
                <p class="dash-sales-today-label">{{ __("Today's net after expenses") }}</p>
                <p class="dash-sales-today-value">৳ {{ number_format($todaysSalesNet, 2) }}</p>
                <div class="dash-sales-today-breakdown" aria-label="{{ __('Sales and expenses') }}">
                    <div class="dash-sales-today-stat">
                        <span class="dash-sales-today-stat-label is-full">{{ __("Today's sold amount") }}</span>
                        <span class="dash-sales-today-stat-label is-short">{{ __('Sales') }}</span>
                        <strong>৳ {{ number_format($todaysSalesAmount, 2) }}</strong>
                    </div>
                    <div class="dash-sales-today-stat is-spend">
                        <span class="dash-sales-today-stat-label is-full">{{ __("Today's expenses") }}</span>
                        <span class="dash-sales-today-stat-label is-short">{{ __('Spent') }}</span>
                        <strong>৳ {{ number_format($todaysExpensesAmount, 2) }}</strong>
                    </div>
                    <div class="dash-sales-today-stat is-net">
                        <span class="dash-sales-today-stat-label is-full">{{ __('Net after expenses') }}</span>
                        <span class="dash-sales-today-stat-label is-short">{{ __('Net') }}</span>
                        <strong>৳ {{ number_format($todaysSalesNet, 2) }}</strong>
                    </div>
                </div>
                <div class="dash-sales-today-meta">
                    <span>{{ __(':count sales', ['count' => number_format($todaysSalesCount)]) }}</span>
                    <span>{{ __('Qty :qty', ['qty' => number_format($todaysSoldQty, 3)]) }}</span>
                    <span @class([
                        'dash-sales-today-delta',
                        'is-up' => $cards['sales_delta']['up'] ?? true,
                        'is-down' => ! ($cards['sales_delta']['up'] ?? true),
                    ])>
                        <span aria-hidden="true">{{ ($cards['sales_delta']['up'] ?? true) ? '▲' : '▼' }}</span>
                        {{ $cards['sales_delta']['label'] ?? '0' }}
                        <span>{{ __('vs yesterday') }}</span>
                    </span>
                </div>
            </div>
            <div class="dash-sales-today-actions">
                @if (auth()->user()?->hasPermission('sales.manage'))
                    <a href="{{ $salesTodayUrl }}" class="dash-sales-today-chip">{{ __("View today's sales") }}</a>
                    <a href="{{ route('sales.create') }}" class="dash-sales-today-chip is-solid">
                        <x-icon name="plus" :size="13" />
                        {{ __('New sale') }}
                    </a>
                @endif
                @if (auth()->user()?->hasPermission('expenses.manage'))
                    <a href="{{ route('expenses.index', ['date' => $dashboard['date']]) }}" class="dash-sales-today-chip">{{ __("Today's expenses") }}</a>
                    <a href="{{ route('expenses.create', ['date' => $dashboard['date']]) }}" class="dash-sales-today-chip">
                        <x-icon name="plus" :size="13" />
                        {{ __('Add expense') }}
                    </a>
                @endif
            </div>
        </section>

        {{-- Hero metrics --}}
        <div class="grid grid-cols-2 gap-2.5 xl:grid-cols-4">
            @foreach ($heroCards as $card)
                <a href="{{ $card['href'] ?? '#' }}" @class(['hero-metric', 'is-featured' => $card['featured'] ?? false])>
                    <div class="relative z-10 flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-ink-muted">{{ $card['label'] }}</p>
                            <p class="mt-0.5 text-[20px] font-extrabold tracking-tight text-ink">{{ $card['value'] }}</p>
                            @if (! empty($card['meta']))
                                <p class="mt-1 text-[10px] font-semibold text-ink-soft">{{ $card['meta'] }}</p>
                            @endif
                            <span class="{{ ($card['up'] ?? true) ? 'delta-up' : 'delta-down' }} mt-1.5">
                                <x-icon :name="($card['up'] ?? true) ? 'trending-up' : 'trending-down'" :size="11" />
                                {{ $card['delta'] }}
                            </span>
                        </div>
                        <span class="hero-metric-icon {{ $card['tone'] }}">
                            <x-icon :name="$card['icon']" :size="15" />
                        </span>
                    </div>
                    <svg class="hero-metric-wave" viewBox="0 0 200 48" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M0 30 C40 10, 70 42, 110 24 C145 8, 170 28, 200 16 L200 48 L0 48 Z" fill="{{ $card['wave'] }}" opacity="0.35" />
                        <path d="M0 34 C45 18, 75 44, 115 28 C150 14, 175 32, 200 22 L200 48 L0 48 Z" fill="{{ $card['wave'] }}" opacity="0.55" />
                    </svg>
                </a>
            @endforeach
        </div>

        {{-- Chart + today's summary --}}
        <div class="grid gap-2.5 xl:grid-cols-3" data-dashboard-charts
            data-sales-trend='@json($charts['sales_trend'])'
            data-location-sales='@json($charts['location_sales'])'
            data-product-sales='@json($charts['product_sales'])'
            data-shipment-overview='@json($charts['shipment_overview'])'
            data-inventory-movement='@json($charts['inventory_movement'])'
        >
            <x-card class="xl:col-span-2">
                <x-slot:header>
                    <div class="flex w-full items-center justify-between gap-2">
                        <div>
                            <h2 class="text-[13px] font-bold text-ink">{{ __('Sales overview') }}</h2>
                            <p class="text-[11px] font-medium text-ink-muted">{{ __('Last 14 days') }}</p>
                        </div>
                        <span class="glass-chip glass-chip-green">
                            {{ __('Today') }} ৳ {{ number_format($todaysSalesAmount, 2) }}
                        </span>
                    </div>
                </x-slot:header>
                <div class="h-48 sm:h-56"><canvas data-chart="sales_trend"></canvas></div>
            </x-card>

            <x-card>
                <x-slot:header>
                    <div class="flex w-full items-center justify-between gap-2">
                        <div>
                            <h2 class="text-[13px] font-bold text-ink">{{ __('Today’s pulse') }}</h2>
                            <p class="text-[11px] font-medium text-ink-muted">{{ \Carbon\Carbon::parse($dashboard['date'])->translatedFormat('d M Y') }}</p>
                        </div>
                        <x-button href="{{ route('daily-summary.index') }}" variant="secondary" size="sm">{{ __('View') }}</x-button>
                    </div>
                </x-slot:header>
                <ul class="grid grid-cols-2 gap-x-2 gap-y-1.5">
                    @foreach ($summaryRows as [$label, $value, $icon, $tone])
                        <li class="summary-item">
                            <span class="summary-item-icon hero-metric-icon {{ $tone }} !shadow-none">
                                <x-icon :name="$icon" :size="12" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-semibold text-ink-muted">{{ $label }}</p>
                                <p class="break-words text-[12.5px] font-bold leading-tight text-ink">{{ $value }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>

        {{-- Locations --}}
        <div>
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 class="text-[13px] font-bold text-ink">{{ __('Locations') }}</h2>
                <x-button href="{{ route('locations.index') }}" variant="ghost" size="sm">{{ __('View all') }}</x-button>
            </div>
            <div class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($locations as $index => $location)
                    @php $tone = $locationTones[$index % count($locationTones)]; @endphp
                    <div class="location-tile">
                        <div class="flex items-start gap-2">
                            <span class="hero-metric-icon {{ $tone }}">
                                <x-icon name="map-pin" :size="13" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-[10px] font-bold uppercase tracking-wide text-ink-soft">{{ $location['code'] }}</p>
                                <h3 class="truncate text-[12.5px] font-bold text-ink">{{ $location['name'] }}</h3>
                            </div>
                        </div>
                        <dl class="mt-2 grid grid-cols-2 gap-1.5 text-[12px]">
                            <div class="rounded-lg bg-slate-50 px-2 py-1.5">
                                <dt class="text-[10px] font-bold uppercase text-ink-muted">{{ __('Stock') }}</dt>
                                <dd class="mt-0.5 font-bold text-ink">{{ number_format((float) $location['available_stock'], 0) }}</dd>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-2 py-1.5">
                                <dt class="text-[10px] font-bold uppercase text-ink-muted">{{ __('Sales') }}</dt>
                                <dd class="mt-0.5 font-bold text-emerald-600">{{ number_format((float) $location['sales_amount'], 0) }}</dd>
                            </div>
                        </dl>
                        <a href="{{ route('inventory.index', ['location_id' => $location['id']]) }}" class="mt-2 inline-flex items-center gap-1 text-[12px] font-bold text-brand-600 hover:text-brand-700">
                            {{ __('View details') }}
                            <x-icon name="arrow-right" :size="12" />
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Recent tables --}}
        <div class="grid gap-2.5 xl:grid-cols-2">
            <x-card :padding="false">
                <x-slot:header>
                    <div class="flex w-full items-center justify-between gap-2">
                        <h2 class="text-[13px] font-bold text-ink">{{ __('Recent shipments') }}</h2>
                        <x-button href="{{ route('shipments.index') }}" variant="ghost" size="sm">{{ __('View all') }}</x-button>
                    </div>
                </x-slot:header>

                <div class="dash-recent-list xl:hidden">
                    @forelse ($recentShipments as $shipment)
                        <a href="{{ route('shipments.show', $shipment) }}" class="dash-recent-row">
                            <div>
                                <p class="break-all text-[12.5px] font-extrabold text-brand-600">{{ $shipment->reference_number }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $shipment->location?->name }}</p>
                            </div>
                            <div class="dash-recent-meta">
                                <span @class([
                                    'glass-chip',
                                    'glass-chip-amber' => $shipment->status?->value === 'pending',
                                    'glass-chip-green' => $shipment->status?->value === 'received',
                                    'glass-chip-indigo' => $shipment->status?->value === 'partially_received',
                                    'glass-chip-rose' => in_array($shipment->status?->value, ['cancelled', 'rejected'], true),
                                ])>{{ $shipment->status?->label() }}</span>
                            </div>
                        </a>
                    @empty
                        <x-empty-state
                            icon="truck"
                            :title="__('No shipments yet')"
                            :copy="__('Record a chalan to start receiving stock.')"
                            :href="route('shipments.create')"
                            :action="__('New Shipment')"
                        />
                    @endforelse
                </div>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>{{ __('Reference') }}</th>
                                <th>{{ __('Location') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentShipments as $shipment)
                                <tr>
                                    <td>
                                        <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-brand-600 hover:underline">
                                            {{ $shipment->reference_number }}
                                        </a>
                                    </td>
                                    <td>{{ $shipment->location?->name }}</td>
                                    <td>
                                        <span @class([
                                            'glass-chip',
                                            'glass-chip-amber' => $shipment->status?->value === 'pending',
                                            'glass-chip-green' => $shipment->status?->value === 'received',
                                            'glass-chip-indigo' => $shipment->status?->value === 'partially_received',
                                            'glass-chip-rose' => in_array($shipment->status?->value, ['cancelled', 'rejected'], true),
                                        ])>{{ $shipment->status?->label() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">
                                        <x-empty-state
                                            icon="truck"
                                            :title="__('No shipments yet')"
                                            :copy="__('Record a chalan to start receiving stock.')"
                                            :href="route('shipments.create')"
                                            :action="__('New Shipment')"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card :padding="false">
                <x-slot:header>
                    <div class="flex w-full items-center justify-between gap-2">
                        <h2 class="text-[13px] font-bold text-ink">{{ __('Recent sales') }}</h2>
                        <x-button href="{{ route('sales.index') }}" variant="ghost" size="sm">{{ __('View all') }}</x-button>
                    </div>
                </x-slot:header>

                <div class="dash-recent-list xl:hidden">
                    @forelse ($recentSales as $sale)
                        <a href="{{ route('sales.show', $sale) }}" class="dash-recent-row">
                            <div>
                                <p class="break-all text-[12.5px] font-extrabold text-brand-600">{{ $sale->reference_number }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $sale->location?->name }}</p>
                            </div>
                            <div class="dash-recent-meta">
                                <p class="text-[12px] font-extrabold text-ink">{{ number_format((float) $sale->total_amount, 0) }}</p>
                                <span @class([
                                    'glass-chip',
                                    'glass-chip-amber' => $sale->status?->value === 'draft',
                                    'glass-chip-green' => $sale->status?->value === 'completed',
                                    'glass-chip-rose' => $sale->status?->value === 'cancelled',
                                ])>{{ $sale->status?->label() }}</span>
                            </div>
                        </a>
                    @empty
                        <x-empty-state
                            icon="shopping-cart"
                            :title="__('No sales yet')"
                            :copy="__('Post a sale after stock is available.')"
                            :href="route('sales.create')"
                            :action="__('New')"
                        />
                    @endforelse
                </div>

                <div class="hidden overflow-x-auto xl:block">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>{{ __('Reference') }}</th>
                                <th>{{ __('Location') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td>
                                        <a href="{{ route('sales.show', $sale) }}" class="font-bold text-brand-600 hover:underline">
                                            {{ $sale->reference_number }}
                                        </a>
                                    </td>
                                    <td>{{ $sale->location?->name }}</td>
                                    <td class="font-bold">{{ number_format((float) $sale->total_amount, 0) }}</td>
                                    <td>
                                        <span @class([
                                            'glass-chip',
                                            'glass-chip-amber' => $sale->status?->value === 'draft',
                                            'glass-chip-green' => $sale->status?->value === 'completed',
                                            'glass-chip-rose' => $sale->status?->value === 'cancelled',
                                        ])>{{ $sale->status?->label() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <x-empty-state
                                            icon="shopping-cart"
                                            :title="__('No sales yet')"
                                            :copy="__('Post a sale after stock is available.')"
                                            :href="route('sales.create')"
                                            :action="__('New')"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
