<x-layouts.app :title="__('Product-wise Sales')" :subtitle="__('Completed transactions by product')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Sales') }}</p>
                <h1>{{ __('Product-wise Sales') }}</h1>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('sales.index') }}" variant="secondary" size="sm">{{ __('Daily list') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" class="filter-bar filter-bar-dense">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input !min-h-8">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input !min-h-8">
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
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm">{{ __('Filter') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($rows as $row)
                    <article class="space-y-2 px-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-extrabold text-ink">{{ $row->product?->name }}</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $row->product?->unit?->abbreviation }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Total qty') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ number_format((float) $row->total_qty, 3) }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Total amount') }}</p>
                                <p class="mt-0.5 text-[12px] font-extrabold text-ink">{{ number_format((float) $row->total_amount, 2) }}</p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No completed lines for this period.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto xl:block">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Unit') }}</x-table.th>
                            <x-table.th>{{ __('Total qty') }}</x-table.th>
                            <x-table.th>{{ __('Total amount') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <x-table.td class="font-bold">{{ $row->product?->name }}</x-table.td>
                                <x-table.td>{{ $row->product?->unit?->abbreviation }}</x-table.td>
                                <x-table.td>{{ number_format((float) $row->total_qty, 3) }}</x-table.td>
                                <x-table.td class="font-extrabold">{{ number_format((float) $row->total_amount, 2) }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No completed lines for this period.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
