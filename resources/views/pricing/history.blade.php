<x-layouts.app :title="__('Price History')" :subtitle="__('Audit trail of location price changes')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Pricing') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Price History') }}</h1>
            </div>
            <x-button href="{{ route('pricing.index') }}" variant="secondary">{{ __('Current prices') }}</x-button>
        </div>

        <x-card>
            <form method="GET" action="{{ route('pricing.history') }}" class="grid gap-3 md:grid-cols-3">
                <x-form.select name="location_id">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="product_id">
                    <option value="">{{ __('All products') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($filters['product_id'] == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                    <x-button href="{{ route('pricing.history') }}" variant="ghost">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('When') }}</x-table.th>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Old → New') }}</x-table.th>
                            <x-table.th>{{ __('Reason') }}</x-table.th>
                            <x-table.th>{{ __('By') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr>
                                <x-table.td class="text-xs whitespace-nowrap">{{ $row->changed_at?->format('d M Y H:i') }}</x-table.td>
                                <x-table.td class="font-semibold">{{ $row->product?->name }}</x-table.td>
                                <x-table.td>{{ $row->location?->name }}</x-table.td>
                                <x-table.td>
                                    {{ $row->old_selling_price !== null ? number_format((float) $row->old_selling_price, 2) : '—' }}
                                    →
                                    <span class="font-bold">{{ $row->new_selling_price !== null ? number_format((float) $row->new_selling_price, 2) : '—' }}</span>
                                </x-table.td>
                                <x-table.td class="text-xs text-ink-muted">{{ $row->reason ?: '—' }}</x-table.td>
                                <x-table.td class="text-xs">{{ $row->changer?->name ?: '—' }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No price history found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($history->hasPages())
                <div class="border-t border-sidebar-border px-5 py-4">{{ $history->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>