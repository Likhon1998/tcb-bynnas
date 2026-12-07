<x-layouts.app :title="__('Confirm receiving')" :subtitle="__('Post received quantities to location inventory once')">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Shipments') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Confirm') }} {{ $shipment->reference_number }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">
                    {{ $shipment->location?->name }} · {{ __('Review final received quantities. This posts inventory exactly once.') }}
                </p>
            </div>
            <x-button href="{{ route('shipments.show', $shipment) }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-alert type="warning">
            {{ __('Creating or editing a shipment does not change stock. Confirming will add only the received quantities below to :location.', ['location' => $shipment->location?->name]) }}
        </x-alert>

        <x-card>
            <form method="POST" action="{{ route('shipments.confirm.store', $shipment) }}" class="space-y-6">
                @csrf
                <div class="overflow-x-auto table-stack rounded-2xl border border-sidebar-border">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Product') }}</x-table.th>
                                <x-table.th>{{ __('Expected') }}</x-table.th>
                                <x-table.th>{{ __('Received Qty') }}</x-table.th>
                                <x-table.th>{{ __('Unit') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shipment->items as $index => $item)
                                <tr>
                                    <x-table.td>
                                        <p class="font-bold text-ink">{{ $item->product?->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $item->product?->sku }}</p>
                                        <p class="mt-1 text-[11px] font-semibold text-accent-mint-ink">{{ $item->product?->packSummary() }}</p>
                                        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                                    </x-table.td>
                                    <x-table.td>{{ $item->expected_quantity !== null ? number_format((float) $item->expected_quantity, 3) : '—' }}</x-table.td>
                                    <x-table.td>
                                        <input
                                            type="number"
                                            step="0.001"
                                            min="0"
                                            name="items[{{ $index }}][received_quantity]"
                                            value="{{ old("items.$index.received_quantity", $item->received_quantity) }}"
                                            class="ui-input"
                                            required
                                        >
                                        <p class="mt-1 text-[11px] font-medium text-ink-muted">{{ __('Final stock qty in base unit') }}</p>
                                        @error("items.$index.received_quantity")
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </x-table.td>
                                    <x-table.td>{{ $item->unit_name ?: $item->product?->unit?->abbreviation ?: '—' }}</x-table.td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end gap-3 border-t border-sidebar-border pt-5">
                    <x-button href="{{ route('shipments.show', $shipment) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">
                        <x-icon name="circle-check" :size="16" />
                        {{ __('Confirm & Post Inventory') }}
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>