<x-layouts.app :title="__('Sales & Distribution')" :subtitle="__('Independent location sales and product distribution')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Operations') }}</p>
                <h1>{{ __('Sales') }}</h1>
                <p>{{ __('Sales and distribution only update inventory. No profit or loss is calculated.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('sales.by-product', request()->query()) }}" variant="secondary" size="sm">{{ __('Product-wise') }}</x-button>
                <x-button href="{{ route('sales.export.excel', request()->query()) }}" variant="secondary" size="sm">{{ __('Excel') }}</x-button>
                <x-button href="{{ route('sales.create') }}" size="sm"><x-icon name="plus" :size="14" /> {{ __('New') }}</x-button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p>{{ __('Transactions') }}</p><p>{{ number_format($summary['count']) }}</p></div>
            <div class="stat-card stat-card-lime"><p>{{ __('Posted') }}</p><p>{{ number_format($summary['completed']) }}</p></div>
            <div class="stat-card stat-card-lavender"><p>{{ __('Qty out') }}</p><p>{{ number_format((float) $summary['qty_out'], 0) }}</p></div>
        </div>

        <x-card>
            <form method="GET" class="filter-bar filter-bar-dense">
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search reference, employee...') }}" class="ui-input !min-h-8">
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="transaction_type" class="!min-h-8">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected($filters['transaction_type'] === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status" class="!min-h-8">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-form.select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input !min-h-8" title="{{ __('From') }}">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input !min-h-8" title="{{ __('To') }}">
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm"><x-icon name="filter" :size="14" /> {{ __('Filter') }}</x-button>
                    <x-button href="{{ route('sales.index') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($sales as $sale)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('sales.show', $sale) }}" class="block truncate text-[13px] font-extrabold text-ink">{{ $sale->reference_number }}</a>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $sale->sale_date?->format('d M Y') }} · {{ $sale->transaction_type->label() }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $sale->status->badgeClasses() }}">{{ $sale->status->label() }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $sale->location?->name }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Total') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ number_format((float) $sale->total_amount, 0) }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="2">
                            <x-detail-preview-trigger
                                :url="route('sales.show', [$sale, 'modal' => 1])"
                                :title="$sale->reference_number"
                                :subtitle="trim(($sale->location?->name ?: '').' · '.($sale->sale_date?->format('d M Y') ?: '').' · '.$sale->transaction_type->label(), ' ·')"
                            />
                            <a href="{{ route('sales.print', $sale) }}" target="_blank" title="{{ __('Print') }}"><x-icon name="printer" :size="14" /></a>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No sales or distributions found.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto xl:block">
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
                                    <div class="table-actions">
                                        <x-detail-preview-trigger
                                            :url="route('sales.show', [$sale, 'modal' => 1])"
                                            :title="$sale->reference_number"
                                            :subtitle="trim(($sale->location?->name ?: '').' · '.($sale->sale_date?->format('d M Y') ?: '').' · '.$sale->transaction_type->label(), ' ·')"
                                        />
                                        <a href="{{ route('sales.print', $sale) }}" class="table-action" target="_blank" title="{{ __('Print') }}"><x-icon name="printer" :size="14" /></a>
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
