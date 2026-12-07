<x-layouts.app :title="__('Low Stock Alerts')" :subtitle="__('Products at or below reorder level by location')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Inventory') }}</p>
                <h1>{{ __('Low Stock Alerts') }}</h1>
                <p>{{ __('Alerts are location-specific. Reorder level comes from the product catalog.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('inventory.index') }}" variant="secondary" size="sm">{{ __('Back to inventory') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.low-stock') }}" class="filter-bar filter-bar-dense">
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm">{{ __('Filter') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($rows as $row)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-extrabold text-ink">{{ $row->product?->name }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $row->product?->sku }} · {{ $row->product?->unit?->abbreviation }}</p>
                            </div>
                            <span class="status-pill status-pill-inactive shrink-0">{{ __('Low') }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Location') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $row->location?->name }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('On hand') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-accent-coral-ink">{{ number_format((float) $row->quantity_on_hand, 3) }}</p>
                            </div>
                            <div class="col-span-2 rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Reorder level') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ number_format((float) ($row->product?->reorder_level ?? 0), 3) }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="1">
                            <button
                                type="button"
                                data-detail-preview
                                data-url="{{ route('inventory.show', [$row->location, $row->product, 'modal' => 1]) }}"
                                data-title="{{ $row->product?->name }}"
                                data-subtitle="{{ $row->location?->name }} · {{ $row->product?->sku }}"
                                data-loading="{{ __('Loading…') }}"
                            >
                                <x-icon name="eye" :size="14" />
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No low-stock items for the selected filter.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto xl:block">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('On hand') }}</x-table.th>
                            <x-table.th>{{ __('Reorder level') }}</x-table.th>
                            <x-table.th class="text-right">{{ __('Actions') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <x-table.td>
                                    <p class="font-bold text-ink">{{ $row->product?->name }}</p>
                                    <p class="text-xs text-ink-muted">{{ $row->product?->sku }} · {{ $row->product?->unit?->abbreviation }}</p>
                                </x-table.td>
                                <x-table.td>{{ $row->location?->name }}</x-table.td>
                                <x-table.td class="font-extrabold text-accent-coral-ink">{{ number_format((float) $row->quantity_on_hand, 3) }}</x-table.td>
                                <x-table.td>{{ number_format((float) ($row->product?->reorder_level ?? 0), 3) }}</x-table.td>
                                <x-table.td class="text-right">
                                    <div class="table-actions">
                                        <button
                                            type="button"
                                            class="table-action"
                                            title="{{ __('View') }}"
                                            data-detail-preview
                                            data-url="{{ route('inventory.show', [$row->location, $row->product, 'modal' => 1]) }}"
                                            data-title="{{ $row->product?->name }}"
                                            data-subtitle="{{ $row->location?->name }} · {{ $row->product?->sku }} · {{ $row->product?->unit?->abbreviation }}"
                                            data-loading="{{ __('Loading…') }}"
                                        >
                                            <x-icon name="eye" :size="14" />
                                        </button>
                                    </div>
                                </x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No low-stock items for the selected filter.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
