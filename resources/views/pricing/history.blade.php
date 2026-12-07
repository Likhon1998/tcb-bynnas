<x-layouts.app :title="__('Price History')" :subtitle="__('Audit trail of location price changes')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Pricing') }}</p>
                <h1>{{ __('Price History') }}</h1>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('pricing.index') }}" variant="secondary" size="sm">{{ __('Current prices') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('pricing.history') }}" class="filter-bar filter-bar-dense">
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="product_id" class="!min-h-8">
                    <option value="">{{ __('All products') }}</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($filters['product_id'] == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </x-form.select>
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm">{{ __('Filter') }}</x-button>
                    <x-button href="{{ route('pricing.history') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($history as $row)
                    <article class="space-y-2 px-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-extrabold text-ink">{{ $row->product?->name }}</p>
                            <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $row->changed_at?->format('d M Y H:i') }} · {{ $row->location?->name }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Old → New') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">
                                    {{ $row->old_selling_price !== null ? number_format((float) $row->old_selling_price, 2) : '—' }}
                                    →
                                    <span class="font-extrabold">{{ $row->new_selling_price !== null ? number_format((float) $row->new_selling_price, 2) : '—' }}</span>
                                </p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('By') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $row->changer?->name ?: '—' }}</p>
                            </div>
                            @if ($row->reason)
                                <div class="col-span-2 rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                    <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Reason') }}</p>
                                    <p class="mt-0.5 text-[12px] text-ink">{{ $row->reason }}</p>
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No price history found.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto xl:block">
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
                                <x-table.td class="text-xs">{{ $row->changed_at?->format('d M Y H:i') }}</x-table.td>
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
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $history->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
