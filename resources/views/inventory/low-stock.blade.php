<x-layouts.app :title="__('Low Stock Alerts')" :subtitle="__('Products at or below reorder level by location')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Inventory') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Low Stock Alerts') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Alerts are location-specific. Reorder level comes from the product catalog.') }}</p>
            </div>
            <x-button href="{{ route('inventory.index') }}" variant="secondary">{{ __('Back to inventory') }}</x-button>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.low-stock') }}" class="flex flex-wrap gap-3">
                <x-form.select name="location_id" class="min-w-[220px]">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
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