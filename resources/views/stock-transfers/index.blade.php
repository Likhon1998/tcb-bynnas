<x-layouts.app :title="__('Stock Transfers')" :subtitle="__('Move stock between locations with audit trail')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Stock & Logistics') }}</p>
                <h1>{{ __('Stock Transfers') }}</h1>
                <p>{{ __('Creating a transfer removes source stock. Receiving posts destination stock.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('stock-transfers.create') }}" size="sm">
                    <x-icon name="plus" :size="14" /> {{ __('New transfer') }}
                </x-button>
            </div>
        </div>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] lg:hidden">
                @forelse ($transfers as $transfer)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="break-all text-[13px] font-extrabold text-ink">{{ $transfer->reference_number }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $transfer->transfer_date?->translatedFormat('d M Y') }}</p>
                            </div>
                            <span class="status-pill shrink-0">{{ $transfer->status->label() }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('From') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $transfer->fromLocation?->name }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('To') }}</p>
                                <p class="mt-0.5 truncate text-[12px] font-bold text-ink">{{ $transfer->toLocation?->name }}</p>
                            </div>
                        </div>
                        <div class="card-row-actions" data-cols="1">
                            <x-detail-preview-trigger
                                :url="route('stock-transfers.show', [$transfer, 'modal' => 1])"
                                :title="$transfer->reference_number"
                                :subtitle="($transfer->fromLocation?->name ?: '').' → '.($transfer->toLocation?->name ?: '').' · '.$transfer->status->label()"
                            />
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-8 text-center text-[13px] text-ink-muted">{{ __('No transfers yet.') }}</div>
                @endforelse
            </div>

            <div class="hidden xl:block">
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
                            <x-table.td>{{ $transfer->transfer_date?->translatedFormat('d M Y') }}</x-table.td>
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
            </div>
            <div class="border-t border-sidebar-border px-3 py-2.5">{{ $transfers->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
