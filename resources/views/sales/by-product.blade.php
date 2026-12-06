<x-layouts.app :title="__('Product-wise Sales')" :subtitle="__('Completed transactions by product')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Sales') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Product-wise Sales') }}</h1>
            </div>
            <x-button href="{{ route('sales.index') }}" variant="secondary">{{ __('Daily list') }}</x-button>
        </div>

        <x-card>
            <form method="GET" class="grid gap-3 lg:grid-cols-5">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input">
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
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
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