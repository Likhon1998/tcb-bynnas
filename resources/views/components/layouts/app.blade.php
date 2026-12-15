@props([
    'title' => __('Dashboard'),
    'subtitle' => __('Overview of your business operations'),
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csrf-refresh-url" content="{{ route('csrf.token') }}">
    <meta name="theme-color" content="#00471b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="BYNNAS TCB">
    <meta name="format-detection" content="telephone=no">

    <title>{{ $title }} — {{ config('app.name') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=noto-sans-bengali:400,500,600,700,800|plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell text-ink antialiased">
    <script>
        window.tcbLabels = {
            openSidebar: @json(__('Open sidebar')),
            closeSidebar: @json(__('Close sidebar')),
            showPassword: @json(__('Show password')),
            hidePassword: @json(__('Hide password')),
            selectProduct: @json(__('Select a product')),
            pack: @json(__('Pack')),
            piece: @json(__('Piece')),
            bottle: @json(__('Bottle')),
            carton: @json(__('Carton')),
            base: @json(__('Base')),
            bosta: @json(__('Bosta')),
            loading: @json(__('Loading…')),
            loadDetailsFailed: @json(__('Unable to load details.')),
            outOfStock: @json(__('This product has no stock. Choose another product.')),
            insufficientStock: @json(__('Insufficient stock for this operation.')),
            selectLocationFirst: @json(__('Select a location first. Products without stock at that location cannot be sold.')),
            perPack: @json(__('Per')),
            perStockUnit: @json(__('Per stock unit')),
            portion: @json(__('Portion')),
            optionalLeftover: @json(__('Optional leftover')),
            qty: @json(__('Qty')),
        };
    </script>
    <script>
        if (window.matchMedia('(min-width: 1280px)').matches) {
            document.body.classList.add('sidebar-open');
        }
    </script>
    @include('layouts.partials.sidebar')

    <div id="sidebar-overlay" class="sidebar-overlay"></div>

    <div class="app-main">
        <div class="app-page">
            @include('layouts.partials.topbar', [
                'pageTitle' => $title,
                'pageSubtitle' => $subtitle,
            ])

            <main class="app-page-body">
                @if (session('warning'))
                    <div class="mb-3">
                        <x-alert type="warning" :dismissible="true">
                            {{ session('warning') }}
                        </x-alert>
                    </div>
                @endif

                @if (session('status'))
                    <div class="mb-3">
                        <x-alert type="success" :dismissible="true">
                            {{ session('status') }}
                        </x-alert>
                    </div>
                @endif

                @isset($header)
                    <div class="mb-3">
                        {{ $header }}
                    </div>
                @endisset

                {{ $slot }}
            </main>

            @include('layouts.partials.mobile-nav')
        </div>
    </div>

    <div
        id="detail-preview-modal"
        class="ui-modal"
        hidden
        aria-hidden="true"
        role="dialog"
        aria-modal="true"
        aria-labelledby="detail-preview-modal-title"
    >
        <div class="ui-modal-backdrop" data-modal-close="detail-preview-modal"></div>
        <div class="ui-modal-panel ui-modal-panel-wide" role="document">
            <div class="ui-modal-head">
                <div class="min-w-0">
                    <h3 id="detail-preview-modal-title" class="ui-modal-title" data-detail-preview-title>{{ __('Details') }}</h3>
                    <p class="ui-modal-sub" data-detail-preview-subtitle></p>
                </div>
                <button type="button" class="ui-modal-close" data-modal-close="detail-preview-modal" aria-label="{{ __('Close') }}">
                    <x-icon name="x" :size="15" />
                </button>
            </div>
            <div class="ui-modal-body ui-modal-body-scroll" data-detail-preview-body>
                <p class="text-sm font-medium text-ink-muted">{{ __('Loading…') }}</p>
            </div>
        </div>
    </div>
</body>
</html>
