<x-layouts.app :title="$product->name" :subtitle="__('Stock ledger for :location', ['location' => $location->name])">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Inventory detail') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ $product->name }}</h1>
                <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $location->name }} · {{ $product->sku }} · {{ $product->packSummary() }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('inventory.index') }}" variant="secondary">{{ __('Inventory') }}</x-button>
                <x-button href="{{ route('inventory.ledger', ['location_id' => $location->id, 'product_id' => $product->id]) }}" variant="secondary">{{ __('Full ledger') }}</x-button>
                <x-button href="{{ route('inventory.adjustments.create', ['location_id' => $location->id, 'product_id' => $product->id]) }}">{{ __('Adjust') }}</x-button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint">
                <p class="text-sm font-bold opacity-80">{{ __('Opening') }}</p>
                <div class="mt-2"><x-stock-qty :product="$product" :quantity="$summary['opening']" class="stock-qty-stat" /></div>
            </div>
            <div class="stat-card stat-card-lime">
                <p class="text-sm font-bold opacity-80">{{ __('Received + Stock In') }}</p>
                <div class="mt-2"><x-stock-qty :product="$product" :quantity="bcadd($summary['received'], $summary['stock_in'], 3)" class="stock-qty-stat" /></div>
            </div>
            <div class="stat-card stat-card-coral">
                <p class="text-sm font-bold opacity-80">{{ __('Stock Out') }}</p>
                <div class="mt-2"><x-stock-qty :product="$product" :quantity="$summary['stock_out']" class="stock-qty-stat" /></div>
            </div>
            <div class="stat-card stat-card-lavender">
                <p class="text-sm font-bold opacity-80">{{ __('Closing / On hand') }}</p>
                <div class="mt-2"><x-stock-qty :product="$product" :quantity="$summary['quantity_on_hand']" class="stock-qty-stat" /></div>
            </div>
        </div>

        <x-card>
            <x-slot:header>
                <div>
                    <h2 class="text-base font-extrabold text-ink">{{ __('Stock calculation') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Closing = Opening + Stock In + Received − Sold − Distributed − Damaged + Adjustments') }}</p>
                </div>
            </x-slot:header>

            <form method="GET" data-live-filter class="mb-5 grid gap-3 md:grid-cols-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="ui-input" title="{{ __('From') }}">
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="ui-input" title="{{ __('To') }}">
            </form>

            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-sm">
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Opening Stock') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['opening']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Stock In') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['stock_in']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Stock Received') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['received']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Stock Sold') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['sold']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Distributed') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['distributed']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Damaged / Lost') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['damaged']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Wastage') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['wastage']" /></dd></div>
                <div class="rounded-2xl bg-surface p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Adjustments (net)') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['adjustments']" /></dd></div>
                <div class="rounded-2xl bg-accent-mint/40 p-3"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Closing Calculated') }}</dt><dd class="mt-1"><x-stock-qty :product="$product" :quantity="$summary['closing_calculated']" /></dd></div>
            </dl>

            @if (! ($filters['date_from'] || $filters['date_to']))
                <p class="mt-4 text-xs font-medium {{ $summary['matches_on_hand'] ? 'text-accent-mint-ink' : 'text-accent-coral-ink' }}">
                    {{ $summary['matches_on_hand'] ? __('Ledger closing matches quantity on hand.') : __('Ledger closing does not match on-hand balance — investigate duplicate or missing movements.') }}
                </p>
            @endif
        </x-card>

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Inventory history') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Every movement for this product at this location') }}</p>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Date') }}</x-table.th>
                            <x-table.th>{{ __('Type') }}</x-table.th>
                            <x-table.th>{{ __('Reference') }}</x-table.th>
                            <x-table.th>{{ __('Qty') }}</x-table.th>
                            <x-table.th>{{ __('Before → After') }}</x-table.th>
                            <x-table.th>{{ __('User') }}</x-table.th>
                            <x-table.th>{{ __('Notes') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $txn)
                            <tr>
                                <x-table.td class="text-xs">{{ $txn->occurred_at?->translatedFormat('d M Y H:i') }}</x-table.td>
                                <x-table.td><span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-bold uppercase text-ink-muted">{{ $txn->type->label() }}</span></x-table.td>
                                <x-table.td class="font-semibold">{{ $txn->reference_number }}</x-table.td>
                                <x-table.td class="font-bold {{ bccomp((string) $txn->quantity, '0', 3) < 0 ? 'text-accent-coral-ink' : 'text-accent-mint-ink' }}">
                                    {{ number_format((float) $txn->quantity, 3) }}
                                </x-table.td>
                                <x-table.td class="text-xs text-ink-muted">{{ number_format((float) $txn->quantity_before, 3) }} → {{ number_format((float) $txn->quantity_after, 3) }}</x-table.td>
                                <x-table.td class="text-xs">{{ $txn->creator?->name ?: '—' }}</x-table.td>
                                <x-table.td class="text-xs text-ink-muted">{{ $txn->displayNotes() }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No ledger movements yet.') }}</td></tr>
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