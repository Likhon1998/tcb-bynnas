@php
    $branch = $dashboard['branch'] ?? null;
    $branchName = $branch['name'] ?? __('Your branch');
    $branchCode = $branch['code'] ?? null;
    $pending = (int) ($dashboard['pending_shipments'] ?? 0);
    $rejected = (int) ($dashboard['rejected_shipments'] ?? 0);
@endphp

<div class="branch-dash">
    <header class="branch-dash-head">
        <div class="min-w-0">
            <p class="branch-dash-kicker">{{ __('Branch dashboard') }}</p>
            <h1 class="branch-dash-title">{{ $branchName }}</h1>
            <p class="branch-dash-meta">
                @if ($branchCode)
                    <span>{{ $branchCode }}</span>
                    <span aria-hidden="true">·</span>
                @endif
                <span>{{ $isToday ? __('Today') : __('Selected day') }} · {{ \Carbon\Carbon::parse($dashboard['date'])->translatedFormat('d M Y') }}</span>
            </p>
        </div>
        @include('dashboard._date-picker')
    </header>

    <section class="branch-dash-money" aria-label="{{ __("Today's money") }}">
        <div class="branch-dash-money-main">
            <p class="branch-dash-money-label">{{ __('Net after expenses') }}</p>
            <p class="branch-dash-money-value">৳ {{ number_format($todaysSalesNet, 2) }}</p>
            <p class="branch-dash-money-sub">
                {{ __('Sales') }} ৳ {{ number_format($todaysSalesAmount, 2) }}
                <span aria-hidden="true">−</span>
                {{ __('Spent') }} ৳ {{ number_format($todaysExpensesAmount, 2) }}
            </p>
            <p class="branch-dash-money-meta">
                <span>{{ __(':count sales', ['count' => number_format($todaysSalesCount)]) }}</span>
                <span>{{ __('Qty :qty', ['qty' => number_format($todaysSoldQty, 3)]) }}</span>
                <span @class(['is-up' => $cards['sales_delta']['up'] ?? true, 'is-down' => ! ($cards['sales_delta']['up'] ?? true)])>
                    {{ ($cards['sales_delta']['up'] ?? true) ? '▲' : '▼' }}
                    {{ $cards['sales_delta']['label'] ?? '0' }}
                    {{ $isToday ? __('vs yesterday') : __('vs previous day') }}
                </span>
            </p>
        </div>
        <div class="branch-dash-money-split">
            <a href="{{ $salesTodayUrl }}" class="branch-dash-money-tile">
                <span>{{ __('Sales') }}</span>
                <strong>৳ {{ number_format($todaysSalesAmount, 2) }}</strong>
            </a>
            <a href="{{ route('expenses.index', ['date' => $dashboard['date']]) }}" class="branch-dash-money-tile is-spend">
                <span>{{ __('Expenses') }}</span>
                <strong>৳ {{ number_format($todaysExpensesAmount, 2) }}</strong>
            </a>
        </div>
    </section>

    <nav class="branch-dash-actions" aria-label="{{ __('Quick actions') }}">
        @if (auth()->user()?->hasPermission('sales.manage'))
            <a href="{{ route('sales.create') }}" class="branch-dash-action is-primary">
                <x-icon name="plus" :size="15" />
                {{ __('New sale') }}
            </a>
        @endif
        @if (auth()->user()?->hasPermission('shipments.manage'))
            <a href="{{ route('shipments.create') }}" class="branch-dash-action">
                <x-icon name="truck" :size="15" />
                {{ __('New chalan') }}
            </a>
        @endif
        @if (auth()->user()?->hasPermission('expenses.manage'))
            <a href="{{ route('expenses.create', ['date' => $dashboard['date']]) }}" class="branch-dash-action">
                <x-icon name="wallet" :size="15" />
                {{ __('Add expense') }}
            </a>
        @endif
        @if (auth()->user()?->hasPermission('inventory.manage'))
            <a href="{{ route('inventory.index') }}" class="branch-dash-action">
                <x-icon name="package" :size="15" />
                {{ __('Stock') }}
            </a>
        @endif
    </nav>

    <section class="branch-dash-kpis" aria-label="{{ __('Branch status') }}">
        <a href="{{ route('inventory.index') }}" class="branch-dash-kpi">
            <span>{{ __('Stock') }}</span>
            <strong>{{ number_format((float) $cards['total_available_stock'], 0) }}</strong>
        </a>
        <a href="{{ route('inventory.low-stock') }}" @class(['branch-dash-kpi', 'is-warn' => (int) $cards['low_stock_products'] > 0])>
            <span>{{ __('Low stock') }}</span>
            <strong>{{ number_format((int) $cards['low_stock_products']) }}</strong>
        </a>
        <a href="{{ route('shipments.index', ['status' => 'pending']) }}" @class(['branch-dash-kpi', 'is-amber' => $pending > 0])>
            <span>{{ __('Waiting for approval') }}</span>
            <strong>{{ number_format($pending) }}</strong>
        </a>
        <a href="{{ route('shipments.index', ['date_from' => $dashboard['date'], 'date_to' => $dashboard['date']]) }}" class="branch-dash-kpi">
            <span>{{ __("Today's chalans") }}</span>
            <strong>{{ number_format((int) $cards['todays_shipments']) }}</strong>
        </a>
        @if ($rejected > 0)
            <a href="{{ route('shipments.index', ['status' => 'rejected']) }}" class="branch-dash-kpi is-warn">
                <span>{{ __('Sent back') }}</span>
                <strong>{{ number_format($rejected) }}</strong>
            </a>
        @endif
    </section>

    <div class="branch-dash-grid" data-dashboard-charts
        data-sales-trend='@json($charts['sales_trend'])'
        data-product-sales='@json($charts['product_sales'])'
        data-shipment-overview='@json($charts['shipment_overview'])'
        data-inventory-movement='@json($charts['inventory_movement'])'
    >
        <section class="branch-dash-panel branch-dash-panel-wide">
            <header class="branch-dash-panel-head">
                <div>
                    <h2>{{ __('Sales trend') }}</h2>
                    <p>{{ __('Last 14 days · this branch') }}</p>
                </div>
            </header>
            <div class="branch-dash-chart"><canvas data-chart="sales_trend"></canvas></div>
        </section>

        <section class="branch-dash-panel">
            <header class="branch-dash-panel-head">
                <div>
                    <h2>{{ __('Low stock') }}</h2>
                    <p>{{ __('Needs attention at this branch') }}</p>
                </div>
                <a href="{{ route('inventory.low-stock') }}">{{ __('View all') }}</a>
            </header>
            <div class="branch-dash-lowlist">
                @forelse ($lowStock as $row)
                    <a href="{{ route('inventory.show', [$row->location_id, $row->product_id]) }}" class="branch-dash-lowrow">
                        <div class="min-w-0">
                            <p class="truncate">{{ $row->product?->name ?? __('Product') }}</p>
                            <span>{{ number_format((float) $row->quantity_on_hand, 3) }}
                                / {{ number_format((float) ($row->product?->reorder_level ?? 0), 3) }}</span>
                        </div>
                        <strong>{{ __('Low') }}</strong>
                    </a>
                @empty
                    <p class="branch-dash-empty">{{ __('No low-stock items right now.') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="branch-dash-lists">
        <section class="branch-dash-panel">
            <header class="branch-dash-panel-head">
                <div>
                    <h2>{{ __('Recent chalans') }}</h2>
                </div>
                <a href="{{ route('shipments.index') }}">{{ __('View all') }}</a>
            </header>
            <div class="branch-dash-table-wrap">
                <table class="branch-dash-table">
                    <thead>
                        <tr>
                            <th>{{ __('Reference') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentShipments as $shipment)
                            <tr>
                                <td>
                                    <a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->reference_number }}</a>
                                </td>
                                <td>{{ $shipment->shipment_date?->translatedFormat('d M') }}</td>
                                <td>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $shipment->status->badgeClasses() }}">
                                        {{ $shipment->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="branch-dash-empty">{{ __('No shipments yet') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="branch-dash-panel">
            <header class="branch-dash-panel-head">
                <div>
                    <h2>{{ __('Recent sales') }}</h2>
                </div>
                <a href="{{ route('sales.index') }}">{{ __('View all') }}</a>
            </header>
            <div class="branch-dash-table-wrap">
                <table class="branch-dash-table">
                    <thead>
                        <tr>
                            <th>{{ __('Reference') }}</th>
                            <th class="text-right">{{ __('Amount') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentSales as $sale)
                            <tr>
                                <td>
                                    <a href="{{ route('sales.show', $sale) }}">{{ $sale->reference_number }}</a>
                                </td>
                                <td class="text-right font-extrabold">৳ {{ number_format((float) $sale->total_amount, 0) }}</td>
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
                                <td colspan="3" class="branch-dash-empty">{{ __('No sales yet') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
