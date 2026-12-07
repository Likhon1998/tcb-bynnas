<x-layouts.app :title="__('Inventory Ledger')" :subtitle="__('Immutable stock movement history')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Inventory') }}</p>
                <h1>{{ __('Inventory Ledger') }}</h1>
                <p>{{ __('Product, location, type, reference, quantity, date, user and notes for every movement.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('inventory.index') }}" variant="secondary" size="sm">{{ __('Stock overview') }}</x-button>
                <x-button href="{{ route('inventory.adjustments.create') }}" size="sm">{{ __('New adjustment') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.ledger') }}" class="filter-bar filter-bar-dense">
                <div class="relative">
                    <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search reference, product, notes...') }}" class="ui-input !min-h-8 pl-9">
                </div>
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
                <x-form.select name="type" class="!min-h-8">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-form.select>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input !min-h-8">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input !min-h-8">
                <div class="filter-actions flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary" size="sm"><x-icon name="filter" :size="14" /> {{ __('Filter') }}</x-button>
                    @if (collect($filters)->filter()->isNotEmpty())
                        <x-button href="{{ route('inventory.ledger') }}" variant="ghost" size="sm">{{ __('Clear') }}</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($transactions as $txn)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <button
                                    type="button"
                                    class="block w-full truncate text-left text-[13px] font-extrabold text-ink"
                                    data-detail-preview
                                    data-url="{{ route('inventory.show', [$txn->location_id, $txn->product_id, 'modal' => 1]) }}"
                                    data-title="{{ $txn->product?->name }}"
                                    data-subtitle="{{ $txn->location?->name }} · {{ $txn->product?->sku }}"
                                    data-loading="{{ __('Loading…') }}"
                                >{{ $txn->product?->name }}</button>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $txn->occurred_at?->format('d M Y H:i') }} · {{ $txn->location?->name }}</p>
                            </div>
                            <span class="shrink-0 text-[13px] font-extrabold {{ bccomp((string) $txn->quantity, '0', 3) < 0 ? 'text-accent-coral-ink' : 'text-accent-mint-ink' }}">
                                {{ number_format((float) $txn->quantity, 3) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Type') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $txn->type->label() }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Reference') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $txn->reference_number ?: '—' }}</p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No ledger entries found.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto xl:block">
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
                                <x-table.td class="text-xs">{{ $txn->occurred_at?->format('d M Y H:i') }}</x-table.td>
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
                <div class="border-t border-sidebar-border px-3 py-2.5">{{ $transactions->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
