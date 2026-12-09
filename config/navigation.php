<?php

/**
 * Main admin sidebar navigation.
 * Grouped into clear sections so importance and workflow are obvious.
 * Modules marked "ready" => false route to a coming-soon foundation page
 * until their domain features are implemented.
 * "permission" gates visibility for non–super-admin users.
 */
return [
    [
        'group' => 'Overview',
        'icon' => 'layout-dashboard',
        'items' => [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'layout-dashboard',
                'ready' => true,
                'permission' => 'dashboard.view',
            ],
        ],
    ],
    [
        'group' => 'Catalog',
        'icon' => 'package',
        'items' => [
            [
                'label' => 'Products',
                'route' => 'products.index',
                'icon' => 'package',
                'ready' => true,
                'permission' => 'products.view',
            ],
            [
                'label' => 'Units',
                'route' => 'product-units.index',
                'icon' => 'ruler',
                'ready' => true,
                'permission' => 'products.manage',
            ],
            [
                'label' => 'Brands',
                'route' => 'product-brands.index',
                'icon' => 'tag',
                'ready' => true,
                'permission' => 'products.manage',
            ],
            [
                'label' => 'Categories',
                'route' => 'product-categories.index',
                'icon' => 'layers',
                'ready' => true,
                'permission' => 'products.manage',
            ],
            [
                'label' => 'Pricing',
                'route' => 'pricing.index',
                'icon' => 'badge-dollar-sign',
                'ready' => true,
                'permission' => 'products.view',
            ],
        ],
    ],
    [
        'group' => 'Stock & Logistics',
        'icon' => 'warehouse',
        'items' => [
            [
                'label' => 'Inventory',
                'route' => 'inventory.index',
                'icon' => 'boxes',
                'ready' => true,
                'permission' => 'inventory.manage',
                // Adjustments live under inventory.* URLs but have their own nav item.
                'match' => [
                    'inventory.index',
                    'inventory.show',
                    'inventory.ledger',
                    'inventory.low-stock',
                    'inventory.opening.*',
                ],
            ],
            [
                'label' => 'Shipments',
                'route' => 'shipments.index',
                'icon' => 'truck',
                'ready' => true,
                'permission' => 'shipments.manage',
            ],
            [
                'label' => 'Stock Adjustments',
                'route' => 'stock-adjustments.index',
                'icon' => 'sliders-horizontal',
                'ready' => true,
                'permission' => 'stock-adjustments.manage',
                'match' => [
                    'stock-adjustments.*',
                    'inventory.adjustments.*',
                ],
            ],
            [
                'label' => 'Wastage',
                'route' => 'wastages.index',
                'icon' => 'trash-2',
                'ready' => true,
                'permission' => 'wastage.manage',
                'match' => [
                    'wastages.*',
                ],
            ],
            [
                'label' => 'Stock Transfers',
                'route' => 'stock-transfers.index',
                'icon' => 'arrow-left-right',
                'ready' => true,
                'permission' => 'stock-transfers.manage',
            ],
        ],
    ],
    [
        'group' => 'Sales',
        'icon' => 'shopping-cart',
        'items' => [
            [
                'label' => 'Sales & Distribution',
                'route' => 'sales.index',
                'icon' => 'shopping-cart',
                'ready' => true,
                'permission' => 'sales.manage',
            ],
        ],
    ],
    [
        'group' => 'Workforce',
        'icon' => 'users',
        'items' => [
            [
                'label' => 'Workers',
                'route' => 'workers.index',
                'icon' => 'hard-hat',
                'ready' => true,
                'permission' => 'workers.manage',
            ],
            [
                'label' => 'Attendance',
                'route' => 'attendance.index',
                'icon' => 'clipboard-check',
                'ready' => true,
                'permission' => 'workers.manage',
            ],
        ],
    ],
    [
        'group' => 'Insights',
        'icon' => 'chart-column',
        'items' => [
            [
                'label' => 'Reports',
                'route' => 'reports.index',
                'icon' => 'file-bar-chart',
                'ready' => true,
                'permission' => 'reports.view',
            ],
            [
                'label' => 'Daily Summary',
                'route' => 'daily-summary.index',
                'icon' => 'calendar-check',
                'ready' => true,
                'permission' => 'reports.view',
            ],
            [
                'label' => 'Activity Logs',
                'route' => 'activity-logs.index',
                'icon' => 'history',
                'ready' => true,
                'permission' => 'reports.view',
            ],
        ],
    ],
    [
        'group' => 'System',
        'icon' => 'settings',
        'items' => [
            [
                'label' => 'Locations',
                'route' => 'locations.index',
                'icon' => 'map-pin',
                'ready' => true,
                'permission' => 'locations.manage',
            ],
            [
                'label' => 'User Management',
                'route' => 'users.index',
                'icon' => 'user-cog',
                'ready' => true,
                'permission' => 'users.manage',
            ],
            [
                'label' => 'Settings',
                'route' => 'settings.index',
                'icon' => 'settings',
                'ready' => true,
                'permission' => 'settings.manage',
            ],
        ],
    ],
];
