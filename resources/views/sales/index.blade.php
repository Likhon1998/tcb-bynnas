<x-layouts.app :title="__('Sales & Distribution')" :subtitle="__('Independent location sales and product distribution')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Sales & Distribution') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Sales and distribution only update inventory. No profit or loss is calculated.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('sales.by-product', request()->query()) }}" variant="secondary">{{ __('Product-wise') }}</x-button>
                <x-button href="{{ route('sales.export.excel', request()->query()) }}" variant="secondary">{{ __('Excel export') }}</x-button>
                <x-button href="{{ route('sales.create') }}"><x-icon name="plus" :size="16" /> {{ __('New transaction') }}</x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Transactions') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['count']) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Posted') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($summary['completed']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Qty out') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $summary['qty_out'], 3) }}</p></div>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 lg:grid-cols-6">
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search reference, employee...') }}" class="ui-input lg:col-span-2">
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="transaction_type">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected($filters['transaction_type'] === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-form.select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input" title="{{ __('From') }}">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input" title="{{ __('To') }}">
                <div class="flex flex-wrap gap-2 lg:col-span-6">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                    <x-button href="{{ route('sales.index') }}" variant="ghost">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Reference') }}</x-table.th>
                            <x-table.th>{{ __('Date') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Type') }}</x-table.th>
                            <x-table.th>{{ __('Employee') }}</x-table.th>
                            <x-table.th>{{ __('Total') }}</x-table.th>
                            <x-table.th>{{ __('Status') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('sales.show', $sale) }}" class="font-bold hover:text-brand-700">{{ $sale->reference_number }}</a>
                                    <p>{{ $sale->items_count }} {{ __('item(s)') }}</p>
                                </x-table.td>
                                <x-table.td>{{ $sale->sale_date?->format('d M Y') }}</x-table.td>
                                <x-table.td>{{ $sale->location?->name }}</x-table.td>
                                <x-table.td>{{ $sale->transaction_type->label() }}</x-table.td>
                                <x-table.td>{{ $sale->responsible_employee ?: '—' }}</x-table.td>
                                <x-table.td class="font-extrabold">{{ number_format((float) $sale->total_amount, 2) }}</x-table.td>
                                <x-table.td><span class="rounded-full font-bold uppercase {{ $sale->status->badgeClasses() }}">{{ $sale->status->label() }}</span></x-table.td>
                                <x-table.td>
                                    <div class="flex justify-end">
                                        <x-detail-preview-trigger
                                            :url="route('sales.show', [$sale, 'modal' => 1])"
                                            :title="$sale->reference_number"
                                            :subtitle="trim(($sale->location?->name ?: '').' · '.($sale->sale_date?->format('d M Y') ?: '').' · '.$sale->transaction_type->label(), ' ·')"
                                        />
                                        <a href="{{ route('sales.print', $sale) }}" target="_blank" title="{{ __('Print') }}"><x-icon name="printer" :size="14" /></a>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No sales or distributions found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sales->hasPages())
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $sales->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>