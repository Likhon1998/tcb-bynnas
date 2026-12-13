<x-layouts.app :title="__('Daily Business Summary')" :subtitle="__('Owner snapshot for any operating day')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Insights') }}</p>
                <h1>{{ __('Daily Business Summary') }}</h1>
                <p>{{ __(':label — compiled from shipments, sales, attendance, inventory and adjustments.', ['label' => $summary['label']]) }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('daily-summary.print', ['date' => $date]) }}" variant="secondary" size="sm" target="_blank"><x-icon name="printer" :size="14" /> {{ __('Print') }}</x-button>
                <x-button href="{{ route('daily-summary.export.pdf', ['date' => $date]) }}" variant="secondary" size="sm" target="_blank"><x-icon name="scroll-text" :size="14" /> {{ __('PDF') }}</x-button>
                <x-button href="{{ route('daily-summary.export.excel', ['date' => $date]) }}" variant="secondary" size="sm">{{ __('Excel') }}</x-button>
            </div>
        </div>

        <header class="report-document-letterhead">
            <div>
                <p class="report-document-brand">{{ config('app.name') }}</p>
                <p class="report-document-tag">{{ __('Official daily operations snapshot') }}</p>
            </div>
            <div class="report-document-meta">
                <strong>{{ $summary['label'] }}</strong>
                <span>{{ __('Owner summary') }}</span>
            </div>
        </header>

        <x-card>
            <form method="GET" class="filter-bar filter-bar-dense">
                <input type="date" name="date" value="{{ $date }}" class="ui-input !min-h-8" required title="{{ __('Select date') }}">
                @if ($date !== now()->toDateString())
                    <div class="filter-actions flex flex-wrap gap-2">
                        <x-button href="{{ route('daily-summary.index', ['date' => now()->toDateString()]) }}" variant="ghost" size="sm">{{ __('Today') }}</x-button>
                    </div>
                @endif
            </form>
        </x-card>

        <div class="stat-grid-4">
            @foreach ([
                [__('Total Shipments'), $summary['totals']['shipments'], 'stat-card-mint'],
                [__('Products Received'), number_format((float) $summary['totals']['products_received'], 3), 'stat-card-lime'],
                [__('Total Sales Amount'), number_format((float) $summary['totals']['sales_amount'], 2), 'stat-card-lavender'],
                [__("Today's expenses"), number_format((float) ($summary['totals']['expenses_amount'] ?? 0), 2), 'stat-card-coral'],
                [__('Net after expenses'), number_format((float) ($summary['totals']['sales_net'] ?? $summary['totals']['sales_amount']), 2), 'stat-card-lavender'],
                [__('Quantity Sold'), number_format((float) $summary['totals']['quantity_sold'], 3), 'stat-card-coral'],
                [__('Distributions'), $summary['totals']['distributions'], 'stat-card-mint'],
                [__('Distribution Qty'), number_format((float) $summary['totals']['distribution_qty'], 3), 'stat-card-lime'],
                [__('Active Workers'), $summary['totals']['active_workers'], 'stat-card-lavender'],
                [__('Remaining Inventory'), number_format((float) $summary['totals']['remaining_stock'], 3), 'stat-card-coral'],
            ] as [$label, $value, $tone])
                <div class="stat-card {{ $tone }}">
                    <p class="text-sm font-bold opacity-80">{{ $label }}</p>
                    <p class="mt-2 text-xl font-bold">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-card>
                <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Driver names') }}</h2></x-slot:header>
                <ul class="space-y-2 text-sm font-semibold text-ink">
                    @forelse ($summary['drivers'] as $driver)
                        <li class="rounded-xl bg-surface px-3 py-2">{{ $driver }}</li>
                    @empty
                        <li class="text-ink-muted">{{ __('No drivers recorded.') }}</li>
                    @endforelse
                </ul>
            </x-card>
            <x-card>
                <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Vehicle registration') }}</h2></x-slot:header>
                <ul class="space-y-2 text-sm font-semibold text-ink">
                    @forelse ($summary['vehicles'] as $vehicle)
                        <li class="rounded-xl bg-surface px-3 py-2">{{ $vehicle }}</li>
                    @empty
                        <li class="text-ink-muted">{{ __('No vehicles recorded.') }}</li>
                    @endforelse
                </ul>
            </x-card>
            <x-card>
                <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Worker names') }}</h2></x-slot:header>
                <ul class="space-y-2 text-sm font-semibold text-ink">
                    @forelse ($summary['workers'] as $worker)
                        <li class="rounded-xl bg-surface px-3 py-2">{{ $worker }}</li>
                    @empty
                        <li class="text-ink-muted">{{ __('No active workers.') }}</li>
                    @endforelse
                </ul>
            </x-card>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <x-card :padding="false">
                <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Location-wise receiving') }}</h2></div></x-slot:header>
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Received qty') }}</x-table.th>
                        <x-table.th>{{ __('Shipments') }}</x-table.th>
                    </x-slot:head>
                    @foreach ($summary['receiving_by_location'] as $row)
                        <tr>
                            <x-table.td class="font-semibold">{{ $row['location'] }}</x-table.td>
                            <x-table.td>{{ number_format((float) $row['quantity'], 3) }}</x-table.td>
                            <x-table.td>{{ $row['shipments'] }}</x-table.td>
                        </tr>
                    @endforeach
                </x-table.index>
            </x-card>

            <x-card :padding="false">
                <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Location-wise sales') }}</h2></div></x-slot:header>
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Amount') }}</x-table.th>
                        <x-table.th>{{ __('Qty sold') }}</x-table.th>
                        <x-table.th>{{ __('Txns') }}</x-table.th>
                    </x-slot:head>
                    @foreach ($summary['sales_by_location'] as $row)
                        <tr>
                            <x-table.td class="font-semibold">{{ $row['location'] }}</x-table.td>
                            <x-table.td>{{ number_format((float) $row['amount'], 2) }}</x-table.td>
                            <x-table.td>{{ number_format((float) $row['quantity'], 3) }}</x-table.td>
                            <x-table.td>{{ $row['transactions'] }}</x-table.td>
                        </tr>
                    @endforeach
                </x-table.index>
            </x-card>
        </div>

        <x-card :padding="false">
            <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Distribution details') }}</h2><p class="text-xs text-ink-muted">{{ __('Stock out that does not count as sales revenue') }}</p></div></x-slot:header>
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('Reference') }}</x-table.th>
                    <x-table.th>{{ __('Location') }}</x-table.th>
                    <x-table.th>{{ __('Employee') }}</x-table.th>
                    <x-table.th>{{ __('Qty') }}</x-table.th>
                </x-slot:head>
                @forelse ($summary['distributions'] as $distribution)
                    <tr>
                        <x-table.td class="font-semibold">{{ $distribution->reference_number }}</x-table.td>
                        <x-table.td>{{ $distribution->location?->name }}</x-table.td>
                        <x-table.td>{{ $distribution->responsible_employee ?: '—' }}</x-table.td>
                        <x-table.td>{{ number_format((float) $distribution->items->sum('quantity'), 3) }}</x-table.td>
                    </tr>
                @empty
                    <tr><x-table.td colspan="4" class="text-ink-muted">{{ __('No distributions on this date.') }}</x-table.td></tr>
                @endforelse
            </x-table.index>
        </x-card>

        <div class="grid gap-4 xl:grid-cols-2">
            <x-card :padding="false">
                <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Remaining inventory') }}</h2><p class="text-xs text-ink-muted">{{ __('Current on-hand by location') }}</p></div></x-slot:header>
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Stock') }}</x-table.th>
                    </x-slot:head>
                    @foreach ($summary['remaining_inventory'] as $row)
                        <tr>
                            <x-table.td class="font-semibold">{{ $row->location }}</x-table.td>
                            <x-table.td>{{ number_format((float) $row->stock, 3) }}</x-table.td>
                        </tr>
                    @endforeach
                </x-table.index>
            </x-card>

            <x-card :padding="false">
                <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Stock adjustments') }}</h2></div></x-slot:header>
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Reference') }}</x-table.th>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Type') }}</x-table.th>
                        <x-table.th>{{ __('Reason') }}</x-table.th>
                    </x-slot:head>
                    @forelse ($summary['adjustments'] as $adjustment)
                        <tr>
                            <x-table.td class="font-semibold">{{ $adjustment->reference_number }}</x-table.td>
                            <x-table.td>{{ $adjustment->location?->name }}</x-table.td>
                            <x-table.td>{{ $adjustment->type->label() }}</x-table.td>
                            <x-table.td>{{ $adjustment->reason ?: '—' }}</x-table.td>
                        </tr>
                    @empty
                        <tr><x-table.td colspan="4" class="text-ink-muted">{{ __('No adjustments on this date.') }}</x-table.td></tr>
                    @endforelse
                </x-table.index>
            </x-card>
        </div>

        <x-card>
            <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Operational notes') }}</h2></x-slot:header>
            <ul class="space-y-2 text-sm text-ink-muted">
                @forelse ($summary['notes'] as $note)
                    <li class="rounded-2xl bg-surface px-4 py-3 font-medium text-ink">{{ $note }}</li>
                @empty
                    <li>{{ __('No operational notes recorded for this date.') }}</li>
                @endforelse
            </ul>
        </x-card>

        <x-card :padding="false">
            <x-slot:header><div class="px-5 pt-1"><h2 class="text-base font-extrabold text-ink">{{ __('Shipments detail') }}</h2></div></x-slot:header>
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('Reference') }}</x-table.th>
                    <x-table.th>{{ __('Location') }}</x-table.th>
                    <x-table.th>{{ __('Driver') }}</x-table.th>
                    <x-table.th>{{ __('Vehicle') }}</x-table.th>
                    <x-table.th>{{ __('Status') }}</x-table.th>
                    <x-table.th>{{ __('Qty') }}</x-table.th>
                </x-slot:head>
                @forelse ($summary['shipments'] as $shipment)
                    <tr>
                        <x-table.td class="font-semibold">{{ $shipment->reference_number }}</x-table.td>
                        <x-table.td>{{ $shipment->location?->name }}</x-table.td>
                        <x-table.td>{{ $shipment->driver?->name ?: ($shipment->driver_name ?: '—') }}</x-table.td>
                        <x-table.td>{{ $shipment->vehicle?->plate_number ?: ($shipment->vehicle_registration ?: '—') }}</x-table.td>
                        <x-table.td>{{ $shipment->status->label() }}</x-table.td>
                        <x-table.td>{{ number_format((float) $shipment->total_quantity, 3) }}</x-table.td>
                    </tr>
                @empty
                    <tr><x-table.td colspan="6" class="text-ink-muted">{{ __('No shipments on this date.') }}</x-table.td></tr>
                @endforelse
            </x-table.index>
        </x-card>
    </div>
</x-layouts.app>