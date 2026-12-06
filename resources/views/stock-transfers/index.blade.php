<x-layouts.app :title="__('Stock Transfers')" :subtitle="__('Move stock between locations with audit trail')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Operations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Stock Transfers') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Creating a transfer removes source stock. Receiving posts destination stock.') }}</p>
            </div>
            <x-button href="{{ route('stock-transfers.create') }}"><x-icon name="plus" :size="16" /> {{ __('New transfer') }}</x-button>
        </div>

        <x-card :padding="false">
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('Reference') }}</x-table.th>
                    <x-table.th>{{ __('Date') }}</x-table.th>
                    <x-table.th>{{ __('From') }}</x-table.th>
                    <x-table.th>{{ __('To') }}</x-table.th>
                    <x-table.th>{{ __('Status') }}</x-table.th>
                    <x-table.th></x-table.th>
                </x-slot:head>
                @forelse ($transfers as $transfer)
                    <tr>
                        <x-table.td class="font-bold">
                            <button
                                type="button"
                                class="hover:text-brand-700 font-bold"
                                data-detail-preview
                                data-url="{{ route('stock-transfers.show', [$transfer, 'modal' => 1]) }}"
                                data-title="{{ $transfer->reference_number }}"
                                data-subtitle="{{ $transfer->fromLocation?->name }} → {{ $transfer->toLocation?->name }} · {{ $transfer->status->label() }}"
                                data-loading="{{ __('Loading…') }}"
                            >{{ $transfer->reference_number }}</button>
                        </x-table.td>
                        <x-table.td>{{ $transfer->transfer_date?->format('d M Y') }}</x-table.td>
                        <x-table.td>{{ $transfer->fromLocation?->name }}</x-table.td>
                        <x-table.td>{{ $transfer->toLocation?->name }}</x-table.td>
                        <x-table.td>{{ $transfer->status->label() }}</x-table.td>
                        <x-table.td class="text-right">
                            <div class="table-actions">
                                <x-detail-preview-trigger
                                    :url="route('stock-transfers.show', [$transfer, 'modal' => 1])"
                                    :title="$transfer->reference_number"
                                    :subtitle="($transfer->fromLocation?->name ?: '').' → '.($transfer->toLocation?->name ?: '').' · '.$transfer->status->label()"
                                />
                            </div>
                        </x-table.td>
                    </tr>
                @empty
                    <tr><x-table.td colspan="6" class="text-ink-muted">{{ __('No transfers yet.') }}</x-table.td></tr>
                @endforelse
            </x-table.index>
            <div class="px-3 py-2.5">{{ $transfers->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>