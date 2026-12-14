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
    $isBranchView = (bool) ($dashboard['is_branch_view'] ?? false);

    $heroCards = [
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
        [
            'label' => __('Locations'),
            'value' => $cards['total_locations'],
            'icon' => 'map-pin',
            'tone' => 'green',
            'delta' => (string) $cards['total_locations'],
            'up' => true,
            'wave' => '#63b483',
            'href' => route('locations.index'),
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

    $pageSubtitle = $isBranchView
        ? __('Today at :branch', ['branch' => $dashboard['branch']['name'] ?? __('your branch')])
        : __('Live operations across all locations');
@endphp

<x-layouts.app :title="__('Dashboard')" :subtitle="$pageSubtitle">
    @foreach (($dashboard['alerts'] ?? []) as $alert)
        <x-alert :type="$alert['type']" class="mb-2.5">
            <strong class="font-extrabold">{{ $alert['title'] }}</strong>
            <span class="mx-1">·</span>
            {{ $alert['body'] }}
            <a href="{{ $alert['url'] }}" class="ml-1 font-extrabold underline">{{ __('Open') }}</a>
        </x-alert>
    @endforeach

    @if ($isBranchView)
        @include('dashboard._manager')
    @else
        @include('dashboard._admin')
    @endif
</x-layouts.app>
