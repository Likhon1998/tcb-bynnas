<x-layouts.app :title="$sale->reference_number" :subtitle="__('Transaction details with historical unit prices')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ $sale->transaction_type->label() }} {{ __('details') }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-lg font-bold tracking-tight text-ink">{{ $sale->reference_number }}</h1>
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold uppercase {{ $sale->status->badgeClasses() }}">{{ $sale->status->label() }}</span>
                </div>
                <p class="mt-1 text-sm font-semibold text-ink-muted">
                    {{ $sale->location?->name }} · {{ $sale->sale_date?->translatedFormat('d M Y') }}
                    @if ($sale->responsible_employee)
                        · {{ $sale->responsible_employee }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('sales.index') }}" variant="secondary">{{ __('All') }}</x-button>
                <x-button href="{{ route('sales.print', $sale) }}" variant="secondary" target="_blank"><x-icon name="printer" :size="16" /> {{ __('Print') }}</x-button>
                <x-button href="{{ route('sales.export.pdf', $sale) }}" variant="secondary" target="_blank">{{ __('PDF') }}</x-button>
                @can('update', $sale)
                    <x-button href="{{ route('sales.edit', $sale) }}" variant="secondary"><x-icon name="pencil" :size="16" /> {{ __('Edit') }}</x-button>
                @endcan
                @can('confirm', $sale)
                    <form method="POST" action="{{ route('sales.confirm', $sale) }}">@csrf
                        <x-button type="submit">
                            <x-icon name="circle-check" :size="16" />
                            {{ $sale->status === \App\Enums\SaleStatus::Pending ? __('Approve') : __('Confirm') }}
                        </x-button>
                    </form>
                @endcan
                @can('reject', $sale)
                    <details class="relative">
                        <summary class="list-none">
                            <x-button type="button" variant="secondary">{{ __('Reject') }}</x-button>
                        </summary>
                        <form method="POST" action="{{ route('sales.reject', $sale) }}" class="absolute right-0 z-10 mt-2 w-72 rounded-xl border border-[#e4ebe6] bg-white p-3 shadow-lg">
                            @csrf
                            <label class="ui-label" for="rejection_reason">{{ __('Reason') }}</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" class="ui-input" required placeholder="{{ __('Why is this sale being sent back?') }}"></textarea>
                            <div class="mt-2 flex justify-end">
                                <x-button type="submit" variant="danger" size="sm">{{ __('Send back') }}</x-button>
                            </div>
                        </form>
                    </details>
                @endcan
                @can('cancel', $sale)
                    <form method="POST" action="{{ route('sales.cancel', $sale) }}" onsubmit="return confirm('{{ __('Cancel this transaction and restore stock if posted?') }}')">@csrf
                        <x-button type="submit" variant="danger">{{ __('Cancel') }}</x-button>
                    </form>
                @endcan
            </div>
        </div>

        @error('confirm') <x-alert type="danger">{{ $message }}</x-alert> @enderror
        @error('cancel') <x-alert type="danger">{{ $message }}</x-alert> @enderror
        @error('edit') <x-alert type="danger">{{ $message }}</x-alert> @enderror
        @error('rejection_reason') <x-alert type="danger">{{ $message }}</x-alert> @enderror

        @if ($sale->status === \App\Enums\SaleStatus::Pending)
            <x-alert type="warning">{{ __('Waiting for admin approval. Stock is not reduced yet.') }}</x-alert>
        @elseif ($sale->status === \App\Enums\SaleStatus::Rejected)
            <x-alert type="danger">
                {{ __('Rejected') }}{{ $sale->rejection_reason ? ': '.$sale->rejection_reason : '.' }}
                {{ __('Edit and resubmit for approval.') }}
            </x-alert>
        @else
            <x-alert type="info">
                {{ __('Sale amount uses the unit price saved on each line.') }}
                @if ($sale->inventoryHasBeenPosted())
                    {{ __('Inventory has been posted for this transaction.') }}
                @else
                    {{ __('Inventory is not posted yet (draft).') }}
                @endif
            </x-alert>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Lines') }}</p><p class="mt-2 text-xl font-bold">{{ number_format($sale->items->count()) }}</p></div>
            <div class="stat-card stat-card-lime"><p class="text-sm font-bold opacity-80">{{ __('Qty out') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $sale->items->sum('quantity'), 3) }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Total') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $sale->total_amount, 2) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Inventory') }}</p><p class="mt-2 text-xl font-bold">{{ $sale->inventoryHasBeenPosted() ? __('Posted') : __('Draft') }}</p></div>
        </div>

        <x-card :padding="false">
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Product') }}</x-table.th>
                            <x-table.th>{{ __('Unit') }}</x-table.th>
                            <x-table.th>{{ __('Qty') }}</x-table.th>
                            <x-table.th>{{ __('Unit price (saved)') }}</x-table.th>
                            <x-table.th>{{ __('Total') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <x-table.td>
                                    <p class="font-bold">{{ $item->product?->name }}</p>
                                    <p class="text-xs text-ink-muted">{{ $item->product?->sku }}</p>
                                </x-table.td>
                                <x-table.td>{{ $item->unit_name ?: $item->product?->unit?->abbreviation ?: '—' }}</x-table.td>
                                <x-table.td>{{ $item->product?->formatStockBreakdown($item->quantity) ?: \App\Support\QuantityMeasure::formatPlain($item->quantity) }}</x-table.td>
                                <x-table.td class="font-extrabold">{{ number_format((float) $item->unit_price, 2) }}</x-table.td>
                                <x-table.td>{{ number_format((float) $item->line_total, 2) }}</x-table.td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card>
            <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Audit') }}</h2></x-slot:header>
            <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Created by') }}</dt><dd class="mt-1 font-semibold">{{ $sale->creator?->name ?: '—' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Confirmed by') }}</dt><dd class="mt-1 font-semibold">{{ $sale->confirmer?->name ?: '—' }}</dd><dd class="text-xs text-ink-muted">{{ $sale->inventory_posted_at?->translatedFormat('d M Y H:i') ?: __('Not posted') }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Cancelled by') }}</dt><dd class="mt-1 font-semibold">{{ $sale->canceller?->name ?: '—' }}</dd><dd class="text-xs text-ink-muted">{{ $sale->cancelled_at?->translatedFormat('d M Y H:i') ?: '—' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Inventory txs') }}</dt><dd class="mt-1 font-semibold">{{ $sale->inventoryTransactions->count() }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Notes') }}</dt><dd class="mt-1 font-medium text-ink-muted">{{ $sale->notes ?: '—' }}</dd></div>
            </dl>
        </x-card>
    </div>
</x-layouts.app>