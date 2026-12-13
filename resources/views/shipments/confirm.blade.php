<x-layouts.app :title="__('Review chalan')" :subtitle="__('Check the chalan photo and live product stock before approving')">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Admin approval') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Review') }} {{ $shipment->reference_number }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">
                    {{ $shipment->location?->name }} · {{ $shipment->shipment_date?->translatedFormat('d M Y') }}
                    · {{ __('Entered by') }} {{ $shipment->creator?->name ?: '—' }}
                </p>
            </div>
            <x-button href="{{ route('shipments.show', $shipment) }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-alert type="warning">
            {{ __('Stock is not added when a chalan is saved. Check this chalan photo against the live product stock at :location, then approve to add the received quantities.', ['location' => $shipment->location?->name]) }}
        </x-alert>

        @error('chalan_photos')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @error('checked_against_chalan')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @error('items')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
        @error('rejection_reason')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror

        <x-card>
            <x-slot:header>
                <div>
                    <h2 class="text-base font-extrabold text-ink">{{ __('Chalan photo') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Compare the paper chalan with the products and quantities below.') }}</p>
                </div>
            </x-slot:header>
            <div class="shipment-photo-review">
                @include('shipments._photo-gallery')
            </div>
            @if ($shipment->photos->isEmpty())
                <p class="mt-3 text-sm font-semibold text-accent-coral-ink">{{ __('Add the chalan photo before approving this shipment.') }}</p>
                <x-button href="{{ route('shipments.show', $shipment) }}" variant="secondary" size="sm" class="mt-3">{{ __('Add chalan photo') }}</x-button>
            @endif
        </x-card>

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Live product check') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Live stock is the current quantity at this location. Approval adds the approved quantity.') }}</p>
                </div>
            </x-slot:header>

            <form method="POST" action="{{ route('shipments.confirm.store', $shipment) }}" class="space-y-5 px-4 pb-5 sm:px-5" data-chalan-review>
                @csrf
                <div class="overflow-x-auto table-stack rounded-2xl border border-sidebar-border">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Product') }}</x-table.th>
                                <x-table.th>{{ __('Chalan qty') }}</x-table.th>
                                <x-table.th>{{ __('Live stock') }}</x-table.th>
                                <x-table.th>{{ __('Approve qty') }}</x-table.th>
                                <x-table.th>{{ __('Stock after approval') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shipment->items as $index => $item)
                                @php
                                    $live = (float) ($liveStock[$item->product_id] ?? 0);
                                    $approveQty = (float) old("items.$index.received_quantity", $item->received_quantity);
                                @endphp
                                <tr>
                                    <x-table.td>
                                        <div class="flex items-start gap-2.5">
                                            @if ($item->product?->imageUrl())
                                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="h-12 w-12 rounded-lg object-cover border border-sidebar-border">
                                            @endif
                                            <div>
                                                <p class="font-bold text-ink">{{ $item->product?->name }}</p>
                                                <p class="text-xs text-ink-muted">{{ $item->product?->sku }}</p>
                                                <p class="mt-1 text-[11px] font-semibold text-accent-mint-ink">{{ $item->product?->packSummary() }}</p>
                                                @if ($item->notes)
                                                    <p class="mt-1 text-[11px] text-ink-muted">{{ $item->notes }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                                    </x-table.td>
                                    <x-table.td>
                                        <x-stock-qty :product="$item->product" :quantity="$item->received_quantity" />
                                        <p class="mt-1 text-[11px] font-medium text-ink-muted">
                                            {{ __('Expected') }}:
                                            {{ $item->expected_quantity !== null ? number_format((float) $item->expected_quantity, 3) : '—' }}
                                        </p>
                                    </x-table.td>
                                    <x-table.td>
                                        <div class="shipment-review-live">
                                            <x-stock-qty :product="$item->product" :quantity="$live" />
                                        </div>
                                        <a href="{{ route('inventory.show', [$shipment->location_id, $item->product_id]) }}" class="mt-1 inline-block text-[11px] font-bold text-brand-600 hover:underline">{{ __('Open live stock') }}</a>
                                    </x-table.td>
                                    <x-table.td>
                                        <input
                                            type="number"
                                            step="0.001"
                                            min="0"
                                            name="items[{{ $index }}][received_quantity]"
                                            value="{{ old("items.$index.received_quantity", $item->received_quantity) }}"
                                            class="ui-input"
                                            data-approve-qty
                                            data-live="{{ number_format($live, 3, '.', '') }}"
                                            required
                                        >
                                        <p class="mt-1 text-[11px] font-medium text-ink-muted">{{ $item->unit_name ?: $item->product?->unit?->abbreviation ?: __('Final stock qty in base unit') }}</p>
                                        @error("items.$index.received_quantity")
                                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </x-table.td>
                                    <x-table.td>
                                        <p class="font-extrabold text-ink" data-after-stock>{{ number_format($live + $approveQty, 3) }}</p>
                                        <p class="text-[11px] font-medium text-ink-muted">{{ $item->product?->unit?->abbreviation }}</p>
                                    </x-table.td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <label class="shipment-review-check">
                    <input type="checkbox" name="checked_against_chalan" value="1" class="mt-0.5" @checked(old('checked_against_chalan')) required>
                    <span>{{ __('I checked this chalan photo against the live product stock.') }}</span>
                </label>

                <div class="flex flex-wrap justify-end gap-3 border-t border-sidebar-border pt-4">
                    <x-button href="{{ route('shipments.show', $shipment) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit" :disabled="$shipment->photos->isEmpty()">
                        <x-icon name="circle-check" :size="16" />
                        {{ __('Approve and add to inventory') }}
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card>
            <x-slot:header>
                <div>
                    <h2 class="text-base font-extrabold text-ink">{{ __('Send back for correction') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('If the chalan or live product does not match, send it back. Stock stays unchanged.') }}</p>
                </div>
            </x-slot:header>
            <form method="POST" action="{{ route('shipments.reject', $shipment) }}" class="space-y-3">
                @csrf
                <label class="block text-xs font-bold uppercase tracking-wide text-ink-soft" for="rejection_reason">{{ __('Reason') }}</label>
                <textarea id="rejection_reason" name="rejection_reason" rows="3" class="ui-input" required maxlength="1000" placeholder="{{ __('What should be corrected?') }}">{{ old('rejection_reason') }}</textarea>
                <div class="flex justify-end">
                    <x-button type="submit" variant="danger">{{ __('Send back') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    <script>
        document.querySelectorAll('[data-approve-qty]').forEach((input) => {
            const update = () => {
                const live = Number(input.dataset.live || 0);
                const qty = Number(input.value || 0);
                const target = input.closest('tr')?.querySelector('[data-after-stock]');
                if (target) {
                    target.textContent = (live + qty).toFixed(3);
                }
            };
            input.addEventListener('input', update);
            update();
        });
    </script>
</x-layouts.app>
