<x-layouts.app :title="__('Review chalan')" :subtitle="__('Check the photo, confirm quantities, then approve')">
    <div class="chalan-approve" data-chalan-review>
        <header class="chalan-approve-top">
            <div class="min-w-0">
                <div class="chalan-approve-status">
                    <span>{{ __('Waiting for approval') }}</span>
                    @if ($shipment->photos->isNotEmpty())
                        <span class="chalan-approve-photo-ok">{{ __('Photo ready') }}</span>
                    @else
                        <span class="chalan-approve-photo-need">{{ __('No photo') }}</span>
                    @endif
                </div>
                <h1 class="chalan-approve-title">{{ $shipment->reference_number }}</h1>
                <p class="chalan-approve-meta">
                    {{ $shipment->location?->name }}
                    <span aria-hidden="true">·</span>
                    {{ $shipment->shipment_date?->translatedFormat('d M Y') }}
                    <span aria-hidden="true">·</span>
                    {{ __('Entered by') }} {{ $shipment->creator?->name ?: '—' }}
                </p>
            </div>
            <x-button href="{{ route('shipments.show', $shipment) }}" variant="ghost" size="sm">{{ __('Details') }}</x-button>
        </header>

        @error('confirm')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror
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

        <div class="chalan-approve-workspace">
            <section class="chalan-approve-photo-pane">
                <div class="chalan-approve-pane-head">
                    <h2>{{ __('Chalan photo') }}</h2>
                    <span>{{ $shipment->photos->count() }}</span>
                </div>

                <div class="chalan-approve-photo-body shipment-photo-review">
                    @include('shipments._photo-gallery')
                </div>

                @if ($shipment->photos->isEmpty() || $shipment->photos->count() < 6)
                    <form
                        method="POST"
                        action="{{ route('shipments.photos.store', $shipment) }}"
                        enctype="multipart/form-data"
                        class="chalan-approve-upload"
                    >
                        @csrf
                        <input type="hidden" name="from" value="confirm">
                        <label class="chalan-approve-file" for="chalan_photos_confirm">
                            <x-icon name="upload" :size="14" />
                            <span>{{ $shipment->photos->isEmpty() ? __('Upload chalan photo') : __('Add photo') }}</span>
                            <input
                                id="chalan_photos_confirm"
                                type="file"
                                name="chalan_photos[]"
                                accept="image/jpeg,image/png,image/webp,image/*"
                                multiple
                                onchange="this.form.requestSubmit()"
                            >
                        </label>
                    </form>
                @endif
            </section>

            <form
                method="POST"
                action="{{ route('shipments.confirm.store', $shipment) }}"
                id="chalan-approve-form"
                class="chalan-approve-products-pane"
            >
                @csrf
                <input type="hidden" name="checked_against_chalan" value="1">

                <div class="chalan-approve-pane-head">
                    <h2>{{ __('Products') }}</h2>
                    <span class="chalan-approve-count">{{ $shipment->items->count() }}</span>
                </div>

                <div class="chalan-approve-lines">
                    <div class="chalan-approve-cols" aria-hidden="true">
                        <span>{{ __('Product') }}</span>
                        <span>{{ __('Chalan') }}</span>
                        <span>{{ __('Live') }}</span>
                        <span>{{ __('Approve') }}</span>
                        <span>{{ __('After') }}</span>
                    </div>

                    @foreach ($shipment->items as $index => $item)
                        @php
                            $live = (float) ($liveStock[$item->product_id] ?? 0);
                            $approveQty = (float) old("items.$index.received_quantity", $item->received_quantity);
                            $unit = $item->unit_name ?: $item->product?->unit?->abbreviation;
                        @endphp
                        <article class="chalan-approve-line" data-approve-line>
                            <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">

                            <div class="chalan-approve-line-product">
                                @if ($item->product?->imageUrl())
                                    <img
                                        src="{{ $item->product->imageUrl() }}"
                                        alt=""
                                        class="chalan-approve-thumb"
                                    >
                                @endif
                                <div class="min-w-0">
                                    <p class="chalan-approve-name">{{ $item->product?->name }}</p>
                                    <p class="chalan-approve-sku">{{ $item->product?->sku }}@if ($unit) · {{ $unit }}@endif</p>
                                </div>
                            </div>

                            <div class="chalan-approve-cell" data-label="{{ __('Chalan') }}">
                                <x-stock-qty :product="$item->product" :quantity="$item->received_quantity" />
                            </div>
                            <div class="chalan-approve-cell shipment-review-live" data-label="{{ __('Live') }}">
                                <x-stock-qty :product="$item->product" :quantity="$live" />
                            </div>
                            @php $afterQty = $live + $approveQty; @endphp
                            <label class="chalan-approve-qty" data-label="{{ __('Approve (:unit)', ['unit' => $unit ?: __('unit')]) }}">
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
                                <p class="chalan-approve-unit-hint">
                                    {{ __('Enter stock in :unit (not pack count).', ['unit' => $unit ?: __('unit')]) }}
                                    @if ($item->product)
                                        · {{ $item->product->formatStockBreakdown($approveQty) }}
                                    @endif
                                </p>
                                @error("items.$index.received_quantity")
                                    <p class="chalan-approve-err">{{ $message }}</p>
                                @enderror
                            </label>
                            <div class="chalan-approve-cell chalan-approve-after" data-label="{{ __('After') }}">
                                <strong data-after-stock>
                                    {{ $item->product?->formatStockBreakdown($afterQty) ?: \App\Support\QuantityMeasure::formatPlain($afterQty) }}
                                </strong>
                            </div>
                        </article>
                    @endforeach
                </div>
            </form>
        </div>

        <div class="chalan-approve-bar">
            <p class="chalan-approve-bar-note">
                {{ __('Approve adds stock once.') }}
            </p>
            <div class="chalan-approve-bar-actions">
                <x-button type="button" variant="secondary" size="sm" data-send-back-open>
                    {{ __('Send back') }}
                </x-button>
                <x-button type="submit" form="chalan-approve-form" size="sm">
                    <x-icon name="circle-check" :size="14" />
                    {{ __('Approve and add stock') }}
                </x-button>
            </div>
        </div>

        <div
            class="chalan-approve-modal"
            id="chalan-send-back"
            @if (! $errors->has('rejection_reason') && ! old('rejection_reason')) hidden @endif
        >
            <button type="button" class="chalan-approve-modal-backdrop" data-send-back-cancel aria-label="{{ __('Cancel') }}"></button>
            <div class="chalan-approve-modal-panel" role="dialog" aria-modal="true" aria-labelledby="chalan-send-back-title">
                <form method="POST" action="{{ route('shipments.reject', $shipment) }}" class="space-y-3">
                    @csrf
                    <div>
                        <h2 id="chalan-send-back-title">{{ __('Send back for correction') }}</h2>
                        <p>{{ __('Stock stays unchanged. Tell them what to fix.') }}</p>
                    </div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-ink-soft" for="rejection_reason">{{ __('Reason') }}</label>
                    <textarea
                        id="rejection_reason"
                        name="rejection_reason"
                        rows="3"
                        class="ui-input"
                        required
                        maxlength="1000"
                        placeholder="{{ __('What should be corrected?') }}"
                    >{{ old('rejection_reason') }}</textarea>
                    <div class="flex flex-wrap justify-end gap-2">
                        <x-button type="button" variant="ghost" size="sm" data-send-back-cancel>{{ __('Cancel') }}</x-button>
                        <x-button type="submit" variant="danger" size="sm">{{ __('Send back') }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-approve-qty]').forEach((input) => {
            const update = () => {
                const live = Number(input.dataset.live || 0);
                const qty = Number(input.value || 0);
                const target = input.closest('[data-approve-line]')?.querySelector('[data-after-stock]');
                if (!target) {
                    return;
                }
                const total = live + (Number.isFinite(qty) ? qty : 0);
                target.textContent = Number.isInteger(total)
                    ? String(total)
                    : String(Number(total.toFixed(3)));
            };
            input.addEventListener('input', update);
            update();
        });

        const sendBackPanel = document.getElementById('chalan-send-back');
        document.querySelector('[data-send-back-open]')?.addEventListener('click', () => {
            if (!sendBackPanel) {
                return;
            }
            sendBackPanel.hidden = false;
            sendBackPanel.querySelector('textarea')?.focus();
        });
        document.querySelectorAll('[data-send-back-cancel]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (sendBackPanel) {
                    sendBackPanel.hidden = true;
                }
            });
        });
    </script>
</x-layouts.app>
