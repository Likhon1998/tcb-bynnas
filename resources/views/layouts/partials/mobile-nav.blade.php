@php
    $tabs = [
        [
            'label' => __('Home'),
            'route' => 'dashboard',
            'icon' => 'layout-dashboard',
            'permission' => 'dashboard.view',
            'match' => ['dashboard'],
        ],
        [
            'label' => __('Shipments'),
            'route' => 'shipments.index',
            'icon' => 'truck',
            'permission' => 'shipments.manage',
            'match' => ['shipments.*'],
        ],
        [
            'label' => __('Sales'),
            'route' => 'sales.index',
            'icon' => 'shopping-cart',
            'permission' => 'sales.manage',
            'match' => ['sales.*'],
        ],
        [
            'label' => __('Stock'),
            'route' => 'inventory.index',
            'icon' => 'boxes',
            'permission' => 'inventory.manage',
            'match' => ['inventory.*', 'stock-adjustments.*', 'stock-transfers.*', 'wastages.*'],
        ],
    ];

    $visibleTabs = collect($tabs)->filter(function (array $tab) {
        $permission = $tab['permission'] ?? null;

        return ! $permission || auth()->user()?->hasPermission($permission);
    })->values();

    $alertCounts = collect($appAlerts ?? [])->pluck('count', 'key');
    $tabBadges = [
        'shipments.index' => (int) ($alertCounts['pending_chalans'] ?? 0),
        'sales.index' => (int) ($alertCounts['pending_sales'] ?? 0),
    ];
@endphp

<nav class="mobile-bottom-nav" aria-label="{{ __('Main Menu') }}">
    @foreach ($visibleTabs as $tab)
        @php
            $active = collect($tab['match'])->contains(fn ($pattern) => request()->routeIs($pattern));
            $pendingCount = $tabBadges[$tab['route']] ?? 0;
            $showBadge = $pendingCount > 0;
        @endphp
        <a
            href="{{ route($tab['route']) }}"
            class="mobile-bottom-nav-item {{ $active ? 'is-active' : '' }}"
        >
            <span class="mobile-bottom-nav-icon" aria-hidden="true">
                <x-icon :name="$tab['icon']" :size="20" />
                @if ($showBadge)
                    <span class="mobile-bottom-nav-badge">{{ $pendingCount > 9 ? '9+' : $pendingCount }}</span>
                @endif
            </span>
            <span class="mobile-bottom-nav-label">{{ $tab['label'] }}</span>
        </a>
    @endforeach

    <button
        type="button"
        class="mobile-bottom-nav-item"
        data-mobile-more
        aria-label="{{ __('Open menu') }}"
    >
        <span class="mobile-bottom-nav-icon" aria-hidden="true">
            <x-icon name="menu" :size="20" />
        </span>
        <span class="mobile-bottom-nav-label">{{ __('More') }}</span>
    </button>
</nav>
