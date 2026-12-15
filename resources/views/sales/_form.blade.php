@php
    $isEdit = isset($sale);
    $locationLocked = $isEdit && $sale->inventoryHasBeenPosted();
    $oldItems = old('items');
    if ($oldItems === null && $isEdit) {
        $oldItems = $sale->items->map(function ($item) use ($products) {
            $product = $products->firstWhere('id', $item->product_id);
            $entryUnit = 'unit';
            $entryQty = $item->quantity;
            $entryPortion = '';
            $unitPrice = $item->unit_price;

            if ($product) {
                $measureOptions = \App\Support\QuantityMeasure::optionsForProduct($product);
                $preferred = $measureOptions[0] ?? null;
                $entryUnit = $preferred['key'] ?? ($product->unit?->abbreviation ?: 'unit');
                $factor = (float) ($preferred['factor'] ?? 1);

                if (\App\Support\QuantityMeasure::isWholeCountMeasure($entryUnit)) {
                    $breakdown = $product->stockBreakdown($item->quantity);
                    if ($entryUnit === 'piece' && $breakdown['has_piece']) {
                        $piecesPer = max(1, (int) $product->pieces_per_carton);
                        $entryQty = ($breakdown['packs'] * $piecesPer) + $breakdown['pieces'];
                    } else {
                        $entryQty = $breakdown['packs'];
                    }
                    $entryPortion = bccomp($breakdown['leftover'], '0', 3) > 0
                        ? \App\Support\QuantityMeasure::formatPlain($breakdown['leftover'])
                        : '';
                    if ($factor > 0) {
                        $unitPrice = bcmul(
                            number_format((float) $item->unit_price, 4, '.', ''),
                            number_format($factor, 6, '.', ''),
                            2,
                        );
                    }
                } else {
                    $entryQty = \App\Support\QuantityMeasure::formatPlain($item->quantity);
                }
            }

            return [
                'product_id' => $item->product_id,
                'entry_unit' => $entryUnit,
                'entry_qty' => $entryQty,
                'entry_portion_qty' => $entryPortion,
                'quantity' => $item->quantity,
                'unit_price' => $unitPrice,
            ];
        })->values()->all();
    }
    $oldItems = $oldItems ?: [['product_id' => '', 'entry_qty' => 1, 'entry_portion_qty' => '', 'quantity' => 1, 'unit_price' => '']];
@endphp

<div
    class="space-y-6"
    data-sale-form
    data-price-url="{{ route('pricing.current') }}"
    data-measure-map='@json($measureMap ?? \App\Support\QuantityMeasure::frontendMap())'
>
    <div class="form-grid form-grid-2">
        <x-form.select name="transaction_type" :label="__('Transaction type')" :required="true">
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected((string) old('transaction_type', $sale->transaction_type->value ?? $selectedType) === $type->value)>
                    {{ $type->label() }}
                </option>
            @endforeach
        </x-form.select>
        <x-form.input
            name="sale_date"
            :label="__('Sale date')"
            type="date"
            :value="old('sale_date', isset($sale) ? $sale->sale_date?->format('Y-m-d') : ($selectedDate ?? now()->toDateString()))"
            :required="true"
        />
        <x-form.select name="location_id" :label="__('Location')" :required="true" :disabled="$locationLocked || ($locations->count() === 1)">
            <option value="">{{ __('Select location') }}</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) old('location_id', $sale->location_id ?? $selectedLocationId) === (string) $location->id)>
                    {{ $location->name }}
                </option>
            @endforeach
        </x-form.select>
        @if ($locationLocked || $locations->count() === 1)
            <input type="hidden" name="location_id" value="{{ old('location_id', $sale->location_id ?? $selectedLocationId) }}">
        @endif
        <div class="sm:col-span-2">
            <x-form.input
                name="responsible_employee"
                :label="__('Workers / staff names')"
                :value="old('responsible_employee', $sale->responsible_employee ?? '')"
                placeholder="{{ __('Type multiple names, separated by comma') }}"
            />
            <p class="mt-1 text-[11px] font-medium text-ink-muted">{{ __('Example: Karim, Rahim, Store Helper') }}</p>
        </div>
        <input type="hidden" name="discount_amount" value="0">
    </div>

    @error('items')
        <p class="text-sm font-medium text-red-600">{{ $message }}</p>
    @enderror

    <div class="rounded-2xl border border-sidebar-border p-4">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-ink">{{ __('Products sold') }}</h3>
                <p class="text-xs font-medium text-ink-muted">{{ __('Only products with available stock can be selected. Unit price fills from the product price and can be changed.') }}</p>
            </div>
            <x-button type="button" variant="secondary" size="sm" data-add-sale-line><x-icon name="plus" :size="14" /> {{ __('Add product') }}</x-button>
        </div>

        @if (! $selectedLocationId && $locations->count() > 1)
            <x-alert type="warning" class="mb-3">
                {{ __('Select a location first. Products without stock at that location cannot be sold.') }}
            </x-alert>
        @endif

        <div class="space-y-3" data-sale-lines>
            @foreach ($oldItems as $index => $item)
                @php
                    $selectedProduct = $products->firstWhere('id', $item['product_id'] ?? null);
                    $selectedStock = $item['product_id'] ?? null ? ($stockMap[$item['product_id']] ?? '0') : '';
                    $measureOptions = \App\Support\QuantityMeasure::optionsForProduct($selectedProduct);
                    $selectedMeasure = old("items.$index.entry_unit", $item['entry_unit'] ?? ($measureOptions[0]['key'] ?? 'unit'));
                    $isPackMeasure = \App\Support\QuantityMeasure::isWholeCountMeasure((string) $selectedMeasure);
                    $stockLabel = $selectedProduct && $selectedStock !== ''
                        ? $selectedProduct->formatStockBreakdown($selectedStock)
                        : ($selectedStock !== '' ? \App\Support\QuantityMeasure::formatPlain($selectedStock) : '');
                @endphp
                <div class="sale-line" data-sale-line>
                    <div class="sale-line-field">
                        <label class="sale-line-label">{{ __('Product') }}</label>
                        <select name="items[{{ $index }}][product_id]" class="ui-input" data-sale-product required>
                            <option value="">{{ __('Select product') }}</option>
                            @foreach ($products as $product)
                                @php
                                    $optionStock = (float) ($stockMap[$product->id] ?? 0);
                                    $isSelected = (string) ($item['product_id'] ?? '') === (string) $product->id;
                                    $outOfStock = $optionStock <= 0;
                                    $optionPrice = $priceMap[$product->id] ?? ((float) $product->default_selling_price > 0 ? $product->default_selling_price : null);
                                @endphp
                                <option
                                    value="{{ $product->id }}"
                                    data-price="{{ $priceMap[$product->id] ?? ((float) $product->default_selling_price > 0 ? number_format((float) $product->default_selling_price, 2, '.', '') : '') }}"
                                    data-pack-price="{{ $packPriceMap[$product->id] ?? $product->resolvedPackSellingPrice() ?? '' }}"
                                    data-piece-price="{{ $piecePriceMap[$product->id] ?? $product->resolvedPieceSellingPrice() ?? '' }}"
                                    data-unit="{{ $product->unit?->abbreviation }}"
                                    data-stock="{{ $stockMap[$product->id] ?? 0 }}"
                                    data-stock-label="{{ $product->formatStockBreakdown($stockMap[$product->id] ?? 0) }}"
                                    data-pieces-per-carton="{{ $product->pieces_per_carton ?: 1 }}"
                                    data-base-qty-per-piece="{{ $product->base_qty_per_piece ?: 1 }}"
                                    data-pack-name="{{ $product->packName() }}"
                                    data-piece-name="{{ $product->pieceName() }}"
                                    @selected($isSelected)
                                    @disabled($outOfStock && ! $isSelected)
                                >
                                    {{ $product->name }}
                                    @if ($product->brand)
                                        ({{ $product->brand->name }})
                                    @endif
                                    @if ($outOfStock)
                                        — {{ __('Out of stock') }}
                                    @else
                                        — {{ __('Available stock') }}: {{ $product->formatStockBreakdown($optionStock) }}
                                        @if (! empty($optionPrice))
                                            — {{ number_format((float) $optionPrice, 2) }}/{{ $product->unit?->abbreviation }}
                                        @endif
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <p class="sale-line-meta text-rose-600" data-sale-stock-error hidden></p>
                    </div>
                    <div class="sale-line-field">
                        <label class="sale-line-label">{{ __('Sell as') }}</label>
                        <select name="items[{{ $index }}][entry_unit]" class="ui-input" data-sale-measure>
                            @foreach ($measureOptions as $option)
                                <option value="{{ $option['key'] }}" data-factor="{{ $option['factor'] }}" @selected($selectedMeasure === $option['key'])>
                                    {{ __($option['label']) }}
                                </option>
                            @endforeach
                        </select>
                        <p class="sale-line-meta">&nbsp;</p>
                    </div>
                    <div class="sale-line-field">
                        <label class="sale-line-label" data-sale-qty-label>{{ __('Qty') }}</label>
                        <input
                            type="number"
                            step="{{ $isPackMeasure ? '1' : '0.001' }}"
                            min="{{ $isPackMeasure ? '0' : '0.001' }}"
                            inputmode="{{ $isPackMeasure ? 'numeric' : 'decimal' }}"
                            name="items[{{ $index }}][entry_qty]"
                            value="{{ $item['entry_qty'] ?? 1 }}"
                            class="ui-input"
                            data-sale-entry-qty
                            {{ $isPackMeasure ? '' : 'required' }}
                        >
                        <p class="sale-line-meta" data-sale-qty-meta>&nbsp;</p>
                    </div>
                    <div class="sale-line-field" data-sale-portion-wrap @if (! $isPackMeasure) hidden @endif>
                        <label class="sale-line-label" data-sale-portion-label>{{ __('Portion') }}</label>
                        <input
                            type="number"
                            step="0.001"
                            min="0"
                            inputmode="decimal"
                            name="items[{{ $index }}][entry_portion_qty]"
                            value="{{ $item['entry_portion_qty'] ?? '' }}"
                            class="ui-input"
                            data-sale-portion-qty
                            placeholder="0"
                        >
                        <p class="sale-line-meta" data-sale-portion-meta>{{ __('Optional leftover') }}</p>
                    </div>
                    <div class="sale-line-field">
                        <label class="sale-line-label">{{ __('Stock qty') }}</label>
                        <input
                            type="text"
                            name="items[{{ $index }}][quantity]"
                            value="{{ isset($item['quantity']) ? \App\Support\QuantityMeasure::formatPlain($item['quantity']) : '' }}"
                            class="ui-input bg-white font-bold"
                            data-sale-qty
                            data-sale-base-unit="{{ $selectedProduct?->unit?->abbreviation ?? '' }}"
                            readonly
                            required
                        >
                        <p class="sale-line-meta" data-sale-base-hint>{{ $selectedProduct?->unit?->abbreviation ?: ' ' }}</p>
                    </div>
                    <div class="sale-line-field">
                        <label class="sale-line-label">{{ __('Available stock') }}</label>
                        <input type="text" class="ui-input bg-white font-bold text-brand-700" data-sale-stock readonly value="{{ $stockLabel }}">
                        <p class="sale-line-meta">{{ __('Must be greater than 0 to sell') }}</p>
                    </div>
                    <div class="sale-line-field">
                        <label class="sale-line-label">{{ __('Unit price') }}</label>
                        <input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_price]" value="{{ $item['unit_price'] ?? '' }}" class="ui-input" data-sale-price required>
                        <p class="sale-line-meta" data-sale-price-hint>{{ __('Per stock unit') }}</p>
                    </div>
                    <div class="sale-line-field">
                        <label class="sale-line-label">{{ __('Line total') }}</label>
                        <input type="text" class="ui-input bg-white font-bold" data-sale-line-total readonly value="">
                        <p class="sale-line-meta">&nbsp;</p>
                    </div>
                    <div class="sale-line-remove">
                        <span class="sale-line-label" aria-hidden="true">&nbsp;</span>
                        <button type="button" class="sale-line-remove-btn" data-remove-sale-line title="{{ __('Remove') }}">
                            <x-icon name="trash-2" :size="15" />
                        </button>
                        <p class="sale-line-meta">&nbsp;</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex justify-end">
            <p class="text-sm font-extrabold text-ink">{{ __('Grand total:') }} <span data-sale-grand-total>0.00</span></p>
        </div>
    </div>

    <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes', $sale->notes ?? '')" rows="2" />

    @if ($actorMustAwaitApproval ?? false)
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2.5 text-sm font-semibold text-sky-950">
            {{ __('This sale will wait for admin approval. Stock is reduced only after approval.') }}
        </div>
    @else
        <label class="flex items-center gap-2 text-sm font-semibold text-ink">
            <input
                type="checkbox"
                name="confirm"
                value="1"
                @checked(old('confirm', ! $isEdit || ($sale->inventoryHasBeenPosted() ?? false)))
                class="rounded border-sidebar-border"
            >
            {{ __('Post inventory with this sale (all lines together; blocked if stock is short)') }}
        </label>
    @endif
</div>
