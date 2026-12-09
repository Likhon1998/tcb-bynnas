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
            'label' => __('Products'),
            'route' => 'products.index',
            'icon' => 'package',
            'permission' => 'products.view',
            'match' => ['products.*', 'product-units.*', 'product-brands.*', 'product-categories.*', 'pricing.*'],
        ],
        [
            'label' => __('Stock'),
            'route' => 'inventory.index',
            'icon' => 'boxes',
            'permission' => 'inventory.manage',
            'match' => ['inventory.*', 'shipments.*', 'stock-adjustments.*', 'stock-transfers.*', 'wastages.*'],
        ],
        [
            'label' => __('Sales'),
            'route' => 'sales.index',
            'icon' => 'shopping-cart',
            'permission' => 'sales.manage',
            'match' => ['sales.*'],
        ],
    ];

    $visibleTabs = collect($tabs)->filter(function (array $tab) {
        $permission = $tab['permission'] ?? null;

        return ! $permission || auth()->user()?->hasPermission($permission);
    })->values();
@endphp

<nav class="mobile-bottom-nav" aria-label="{{ __('Main Menu') }}">
    @foreach ($visibleTabs as $tab)
        @php
            $active = collect($tab['match'])->contains(fn ($pattern) => request()->routeIs($pattern));
        @endphp
        <a
            href="{{ route($tab['route']) }}"
            class="mobile-bottom-nav-item {{ $active ? 'is-active' : '' }}"
        >
            <span class="mobile-bottom-nav-icon" aria-hidden="true">
                <x-icon :name="$tab['icon']" :size="20" />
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
