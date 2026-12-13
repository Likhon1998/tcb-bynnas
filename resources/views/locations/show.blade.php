<x-layouts.app :title="$location->name" :subtitle="__('Independent business location details')">
    <div class="location-show page-stack">
        <section class="location-show-hero">
            <div class="location-show-hero-main">
                <div class="location-show-mark" aria-hidden="true">
                    <x-icon name="map-pin" :size="28" />
                </div>
                <div class="min-w-0">
                    <p class="location-show-kicker">{{ __('Location') }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <h1 class="location-show-title">{{ $location->name }}</h1>
                        @if ($location->is_active)
                            <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                        @else
                            <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                        @endif
                        <span class="location-show-code">{{ $location->code }}</span>
                    </div>
                    <p class="location-show-address">
                        <x-icon name="map-pin" :size="14" class="shrink-0 opacity-70" />
                        <span>{{ $location->fullAddress() ?: __('No address set') }}</span>
                    </p>
                </div>
            </div>

            <div class="location-show-actions">
                <x-button href="{{ route('locations.index') }}" variant="secondary" size="sm">{{ __('All locations') }}</x-button>
                <x-button href="{{ route('locations.edit', $location) }}" variant="secondary" size="sm">
                    <x-icon name="pencil" :size="14" />
                    {{ __('Edit') }}
                </x-button>
                <form method="POST" action="{{ route('locations.toggle-status', $location) }}">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" size="sm" :variant="$location->is_active ? 'danger' : 'primary'">
                        <x-icon name="power" :size="14" />
                        {{ $location->is_active ? __('Deactivate') : __('Activate') }}
                    </x-button>
                </form>
            </div>
        </section>

        <section class="location-show-metrics" aria-label="{{ __('Overview') }}">
            <a href="{{ route('inventory.index', ['location_id' => $location->id]) }}" class="location-metric is-mint">
                <span class="location-metric-icon"><x-icon name="boxes" :size="18" /></span>
                <span class="location-metric-copy">
                    <span class="location-metric-label">{{ __('Inventory') }}</span>
                    <span class="location-metric-value">{{ number_format($location->inventories_count) }}</span>
                </span>
            </a>
            <a href="{{ route('shipments.index', ['location_id' => $location->id]) }}" class="location-metric is-lime">
                <span class="location-metric-icon"><x-icon name="truck" :size="18" /></span>
                <span class="location-metric-copy">
                    <span class="location-metric-label">{{ __('Shipments') }}</span>
                    <span class="location-metric-value">{{ number_format($location->shipments_count) }}</span>
                </span>
            </a>
            <a href="{{ route('sales.index', ['location_id' => $location->id]) }}" class="location-metric is-coral">
                <span class="location-metric-icon"><x-icon name="shopping-cart" :size="18" /></span>
                <span class="location-metric-copy">
                    <span class="location-metric-label">{{ __('Sales') }}</span>
                    <span class="location-metric-value">{{ number_format($location->sales_count) }}</span>
                </span>
            </a>
            <div class="location-metric is-sky">
                <span class="location-metric-icon"><x-icon name="users" :size="18" /></span>
                <span class="location-metric-copy">
                    <span class="location-metric-label">{{ __('Login users') }}</span>
                    <span class="location-metric-value">{{ number_format($location->users_count) }}</span>
                </span>
            </div>
        </section>

        <section class="location-show-grid">
            <article class="location-panel">
                <header class="location-panel-head">
                    <div>
                        <h2>{{ __('About this place') }}</h2>
                        <p>{{ __('Basic details for this branch / depot') }}</p>
                    </div>
                </header>
                <div class="location-about">
                    <div class="location-about-row">
                        <span>{{ __('City') }}</span>
                        <strong>{{ $location->city ?: '—' }}</strong>
                    </div>
                    <div class="location-about-row">
                        <span>{{ __('Address') }}</span>
                        <strong>{{ $location->address ?: '—' }}</strong>
                    </div>
                    <div class="location-about-row">
                        <span>{{ __('Local prices') }}</span>
                        <strong>{{ __(':count products priced', ['count' => number_format($location->product_prices_count)]) }}</strong>
                    </div>
                    <div class="location-about-row">
                        <span>{{ __('Stock Adjustments') }}</span>
                        <strong>{{ number_format($location->stock_adjustments_count) }}</strong>
                    </div>
                    <div class="location-about-note">
                        <span>{{ __('Description') }}</span>
                        <p>{{ $location->description ?: __('No description provided.') }}</p>
                    </div>
                </div>
            </article>

            <article class="location-panel">
                <header class="location-panel-head">
                    <div>
                        <h2>{{ __('Quick links') }}</h2>
                        <p>{{ __('Jump into day-to-day work for this location') }}</p>
                    </div>
                </header>
                <div class="location-quick-links">
                    <a href="{{ route('shipments.create', ['location_id' => $location->id]) }}" class="location-quick-link">
                        <span class="location-quick-icon"><x-icon name="truck" :size="16" /></span>
                        <span>
                            <strong>{{ __('New shipment') }}</strong>
                            <em>{{ __('Record today’s chalan') }}</em>
                        </span>
                        <x-icon name="arrow-right" :size="14" class="opacity-50" />
                    </a>
                    <a href="{{ route('sales.create', ['location_id' => $location->id]) }}" class="location-quick-link">
                        <span class="location-quick-icon"><x-icon name="shopping-cart" :size="16" /></span>
                        <span>
                            <strong>{{ __('New sale') }}</strong>
                            <em>{{ __('Sell or distribute stock') }}</em>
                        </span>
                        <x-icon name="arrow-right" :size="14" class="opacity-50" />
                    </a>
                    <a href="{{ route('inventory.index', ['location_id' => $location->id]) }}" class="location-quick-link">
                        <span class="location-quick-icon"><x-icon name="boxes" :size="16" /></span>
                        <span>
                            <strong>{{ __('View inventory') }}</strong>
                            <em>{{ __('Stock at this location') }}</em>
                        </span>
                        <x-icon name="arrow-right" :size="14" class="opacity-50" />
                    </a>
                    <a href="{{ route('users.create', ['location_id' => $location->id]) }}" class="location-quick-link">
                        <span class="location-quick-icon"><x-icon name="user-cog" :size="16" /></span>
                        <span>
                            <strong>{{ __('Assign manager') }}</strong>
                            <em>{{ __('Create user locked to this place') }}</em>
                        </span>
                        <x-icon name="arrow-right" :size="14" class="opacity-50" />
                    </a>
                </div>
            </article>
        </section>

        <section class="location-panel">
            <header class="location-panel-head location-panel-head-row">
                <div>
                    <h2>{{ __('Assigned login users') }}</h2>
                    <p>{{ __('These accounts can only work in this location') }}</p>
                </div>
                <x-button href="{{ route('users.index') }}" variant="secondary" size="sm">
                    <x-icon name="user-cog" :size="14" />
                    {{ __('Manage users') }}
                </x-button>
            </header>

            @if ($location->users->isNotEmpty())
                <div class="location-people">
                    @foreach ($location->users as $user)
                        <div class="location-person">
                            <div class="location-person-avatar" aria-hidden="true">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="location-person-name">{{ $user->name }}</p>
                                <p class="location-person-meta">{{ $user->email }}</p>
                                <p class="location-person-meta">{{ $user->role?->name ?: __('No role') }}</p>
                            </div>
                            @if ($user->is_active)
                                <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="location-empty">
                    <div class="location-empty-icon"><x-icon name="user-cog" :size="22" /></div>
                    <p class="location-empty-title">{{ __('No manager assigned yet') }}</p>
                    <p class="location-empty-text">{{ __('Create a user in System → User Management and set Assigned location to this place.') }}</p>
                    <x-button href="{{ route('users.create', ['location_id' => $location->id]) }}" size="sm" class="mt-3">
                        <x-icon name="plus" :size="14" />
                        {{ __('Add user') }}
                    </x-button>
                </div>
            @endif
        </section>

        <section class="location-show-grid">
            <article class="location-panel">
                <header class="location-panel-head location-panel-head-row">
                    <div>
                        <h2>{{ __('Recent shipments') }}</h2>
                        <p>{{ __('Inbound activity for this location') }}</p>
                    </div>
                    <a href="{{ route('shipments.index', ['location_id' => $location->id]) }}" class="location-panel-link">{{ __('View all') }}</a>
                </header>
                <div class="location-activity">
                    @forelse ($recentShipments as $shipment)
                        <a href="{{ route('shipments.show', $shipment) }}" class="location-activity-row">
                            <div class="min-w-0">
                                <p class="location-activity-title">{{ $shipment->reference_number }}</p>
                                <p class="location-activity-meta">
                                    {{ $shipment->shipment_date?->translatedFormat('d M Y') }}
                                    · {{ $shipment->driver_name ?: ($shipment->supplier_name ?: __('No driver')) }}
                                </p>
                            </div>
                            <span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-ink-muted">
                                {{ $shipment->status->label() }}
                            </span>
                        </a>
                    @empty
                        <div class="location-empty is-compact">
                            <p class="location-empty-text">{{ __('No shipments recorded for this location yet.') }}</p>
                        </div>
                    @endforelse
                </div>
            </article>

            <article class="location-panel">
                <header class="location-panel-head location-panel-head-row">
                    <div>
                        <h2>{{ __('Recent sales') }}</h2>
                        <p>{{ __('Distribution activity for this location') }}</p>
                    </div>
                    <a href="{{ route('sales.index', ['location_id' => $location->id]) }}" class="location-panel-link">{{ __('View all') }}</a>
                </header>
                <div class="location-activity">
                    @forelse ($recentSales as $sale)
                        <a href="{{ route('sales.show', $sale) }}" class="location-activity-row">
                            <div class="min-w-0">
                                <p class="location-activity-title">{{ $sale->reference_number }}</p>
                                <p class="location-activity-meta">{{ $sale->sale_date?->translatedFormat('d M Y') }} · {{ $sale->status->label() }}</p>
                            </div>
                            <p class="location-activity-amount">{{ number_format((float) $sale->total_amount, 2) }}</p>
                        </a>
                    @empty
                        <div class="location-empty is-compact">
                            <p class="location-empty-text">{{ __('No sales recorded for this location yet.') }}</p>
                        </div>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="location-panel">
            <header class="location-panel-head location-panel-head-row">
                <div>
                    <h2>{{ __('Workers at this location') }}</h2>
                    <p>{{ __('Attendance workers for this unit (not login accounts)') }}</p>
                </div>
                <a href="{{ route('workers.index', ['location_id' => $location->id]) }}" class="location-panel-link">{{ __('View all') }}</a>
            </header>

            @if ($workers->isNotEmpty())
                <div class="location-people">
                    @foreach ($workers as $worker)
                        <div class="location-person">
                            <div class="location-person-avatar is-worker" aria-hidden="true">
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($worker->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="location-person-name">{{ $worker->name }}</p>
                                <p class="location-person-meta">{{ $worker->position ?: __('No position') }}</p>
                                <p class="location-person-meta">{{ $worker->phone ?: __('No phone') }}</p>
                            </div>
                            @if ($worker->is_active)
                                <span class="status-pill status-pill-active">{{ __('Active') }}</span>
                            @else
                                <span class="status-pill status-pill-inactive">{{ __('Inactive') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="location-empty is-compact">
                    <p class="location-empty-text">{{ __('No workers assigned to this location yet.') }}</p>
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
