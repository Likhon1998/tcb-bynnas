<x-layouts.app :title="__('Inventory Ledger')" :subtitle="__('Immutable stock movement history')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Inventory') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Inventory Ledger') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Product, location, type, reference, quantity, date, user and notes for every movement.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('inventory.index') }}" variant="secondary">{{ __('Stock overview') }}</x-button>
                <x-button href="{{ route('inventory.adjustments.create') }}">{{ __('New adjustment') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.ledger') }}" class="grid gap-3 lg:grid-cols-4">
                <div class="relative lg:col-span-2">
                    <x-icon name="search" :size="16" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search reference, product, notes...') }}" class="ui-input pl-10">
                </div>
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
                <x-form.select name="type">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-form.select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input">
                <div class="flex flex-wrap gap-2 lg:col-span-4">
                    <x-button type="submit" variant="secondary"><x-icon name="filter" :size="16" /> {{ __('Filter') }}</x-button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <x-button href="{{ route('inventory.ledger') }}" variant="ghost">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Date') }}</x-table.th>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Location') }}</x-table.th>
                            <x-table.th>{{ __('Type') }}</x-table.th>
                            <x-table.th>{{ __('Reference') }}</x-table.th>
                            <x-table.th>{{ __('Qty') }}</x-table.th>
                            <x-table.th>{{ __('User') }}</x-table.th>
                            <x-table.th>{{ __('Notes') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $txn)
                            <tr>
                                <x-table.td class="text-xs whitespace-nowrap">{{ $txn->occurred_at?->format('d M Y H:i') }}</x-table.td>
                                <x-table.td>
                                    <button
                                        type="button"
                                        class="font-bold text-ink hover:text-brand-700 text-left"
                                        data-detail-preview
                                        data-url="{{ route('inventory.show', [$txn->location_id, $txn->product_id, 'modal' => 1]) }}"
                                        data-title="{{ $txn->product?->name }}"
                                        data-subtitle="{{ $txn->location?->name }} · {{ $txn->product?->sku }} · {{ $txn->product?->unit?->abbreviation }}"
                                        data-loading="{{ __('Loading…') }}"
                                    >{{ $txn->product?->name }}</button>
                                    <p class="text-xs text-ink-muted">{{ $txn->product?->sku }}</p>
                                </x-table.td>
                                <x-table.td>{{ $txn->location?->name }}</x-table.td>
                                <x-table.td><span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-bold uppercase text-ink-muted">{{ $txn->type->label() }}</span></x-table.td>
                                <x-table.td class="font-semibold text-xs">{{ $txn->reference_number }}</x-table.td>
                                <x-table.td class="font-bold {{ bccomp((string) $txn->quantity, '0', 3) < 0 ? 'text-accent-coral-ink' : 'text-accent-mint-ink' }}">
                                    {{ number_format((float) $txn->quantity, 3) }}
                                </x-table.td>
                                <x-table.td class="text-xs">{{ $txn->creator?->name ?: '—' }}</x-table.td>
                                <x-table.td class="text-xs text-ink-muted">{{ \Illuminate\Support\Str::limit($txn->notes, 40) ?: '—' }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No ledger entries found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())
                <div class="border-t border-sidebar-border px-5 py-4">{{ $transactions->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>