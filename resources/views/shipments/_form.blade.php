@php
    $isEdit = isset($shipment);
    $oldItems = old('items');
    if ($oldItems === null && $isEdit) {
        $oldItems = $shipment->items->map(fn ($item) => [
            'product_id' => $item->product_id,
            'expected_quantity' => $item->expected_quantity,
            'received_quantity' => $item->received_quantity,
            'unit_cost' => $item->unit_cost,
            'notes' => $item->notes,
            'expires_on' => $item->expires_on?->format('Y-m-d'),
        ])->values()->all();
    }
    $oldItems = $oldItems ?: [['product_id' => '', 'expected_quantity' => '', 'received_quantity' => '', 'unit_cost' => '', 'notes' => '', 'expires_on' => '']];

    $oldWorkers = old('workers');
    if ($oldWorkers === null && $isEdit) {
        $oldWorkers = $shipment->shipmentWorkers->map(fn ($row) => [
            'worker_name' => $row->worker_name,
            'role' => $row->role,
        ])->values()->all();
    }
    $oldWorkers = $oldWorkers ?: [['worker_name' => '', 'role' => '']];

    $oldExpenses = old('expenses');
    if ($oldExpenses === null && $isEdit) {
        $oldExpenses = $shipment->expenses->map(fn ($row) => [
            'title' => $row->title,
            'amount' => $row->amount,
            'notes' => $row->notes,
        ])->values()->all();
    }
    $oldExpenses = $oldExpenses ?: [
        ['title' => '', 'amount' => '', 'notes' => ''],
    ];

    $productOptions = $products->map(fn ($product) => [
        'id' => $product->id,
        'label' => $product->name.' ('.$product->sku.')',
        'unit' => $product->unit?->abbreviation ?? $product->unit?->name ?? '',
        'cost' => (float) $product->default_cost,
        'pack' => $product->packName(),
        'piece' => $product->pieceName(),
        'pieces' => (int) ($product->pieces_per_carton ?: 1),
        'per_piece' => (float) ($product->base_qty_per_piece ?: 1),
        'summary' => $product->packSummary(),
        'measures' => \App\Support\QuantityMeasure::optionsForProduct($product),
    ])->values();
@endphp

<div
    class="shipment-form-body"
    data-shipment-form
    data-products='@json($productOptions)'
    data-pack-qty-label="{{ __(':pack') }}"
>
    {{-- Step 1: Chalan header --}}
    <section class="shipment-block" data-step="1">
        <header class="shipment-block-head">
            <span class="shipment-block-badge">1</span>
            <div>
                <h3>{{ __('Chalan info') }}</h3>
                <p>{{ __('Where stock goes, when the truck arrived, and who brought it.') }}</p>
            </div>
        </header>

        <div class="shipment-block-body">
            <div class="shipment-field-grid">
                <x-form.location-field
                    :locations="$locations"
                    :value="$shipment->location_id ?? ($prefillLocationId ?? ($locations->count() === 1 ? $locations->first()->id : null))"
                    :required="true"
                />

                <x-form.input
                    name="shipment_date"
                    :label="__('Shipment Date')"
                    type="date"
                    :value="old('shipment_date', isset($shipment) ? $shipment->shipment_date?->format('Y-m-d') : now()->toDateString())"
                    :required="true"
                />

                <x-form.input
                    name="arrival_time"
                    :label="__('Arrival Time')"
                    type="time"
                    :value="old('arrival_time', isset($shipment) && $shipment->arrival_time ? \Illuminate\Support\Str::of($shipment->arrival_time)->substr(0, 5) : '')"
                />

                <x-form.input
                    name="responsible_person"
                    :label="__('Responsible persons')"
                    :value="old('responsible_person', $shipment->responsible_person ?? '')"
                    :placeholder="__('Karim, Rahim, Store Helper')"
                />
            </div>

            <div class="shipment-divider">
                <span>{{ __('Transport') }}</span>
            </div>

            <div class="shipment-field-grid">
                <x-form.input
                    name="driver_name"
                    :label="__('Driver')"
                    :value="old('driver_name', $shipment->driver_name ?? '')"
                    :placeholder="__('Driver name')"
                />
                <x-form.input
                    name="driver_phone"
                    type="tel"
                    autocomplete="tel"
                    :label="__('Driver Mobile')"
                    :value="old('driver_phone', $shipment->driver_phone ?? '')"
                    :placeholder="__('Phone / contact number')"
                />
                <x-form.input
                    name="vehicle_registration"
                    :label="__('Truck / Vehicle No.')"
                    :value="old('vehicle_registration', $shipment->vehicle_registration ?? '')"
                    :placeholder="__('Dhaka Metro-Ga-12-3456')"
                />
                <x-form.input
                    name="vehicle_type"
                    :label="__('Vehicle Type')"
                    :value="old('vehicle_type', $shipment->vehicle_type ?? '')"
                    :placeholder="__('Truck, Pickup, Van')"
                />
                <div class="shipment-span-2">
                    <x-form.input
                        name="supplier_name"
                        :label="__('Supplier (optional)')"
                        :value="old('supplier_name', $shipment->supplier_name ?? '')"
                    />
                </div>
            </div>

            @include('shipments._photo-fields', [
                'photoInputId' => 'chalan_photos',
                'existingPhotos' => isset($shipment) ? $shipment->photos : collect(),
            ])
        </div>
    </section>

    {{-- Step 2: Products (main focus) --}}
    <section class="shipment-block shipment-block-focus" data-step="2">
        <header class="shipment-block-head">
            <span class="shipment-block-badge">2</span>
            <div class="min-w-0 flex-1">
                <h3>{{ __('Products from truck') }}</h3>
                <p>{{ __('Choose product, enter how many packs arrived. Stock converts automatically.') }}</p>
            </div>
            <x-button type="button" variant="secondary" size="sm" data-add-product-row>
                <x-icon name="plus" :size="14" /> {{ __('Add product') }}
            </x-button>
        </header>

        @error('items')
            <p class="shipment-inline-error">{{ $message }}</p>
        @enderror

        <div class="receive-list" data-product-rows>
            @foreach ($oldItems as $index => $item)
                @php
                    $selectedProduct = $products->firstWhere('id', $item['product_id'] ?? null);
                    $packEntry = $selectedProduct && isset($item['received_quantity']) && ! isset($item['entry_qty'])
                        ? $selectedProduct->packEntryFromBase($item['received_quantity'])
                        : null;
                    $entryQty = $item['entry_qty'] ?? ($packEntry['packs'] ?? '');
                    $entryPortion = $item['entry_portion_qty'] ?? (
                        $packEntry && bccomp($packEntry['portion_raw'], '0', 3) > 0
                            ? $packEntry['portion']
                            : ''
                    );
                    $packLabel = $selectedProduct?->packName() ?: __('Pack');
                    $unitLabel = $selectedProduct?->unit?->abbreviation ?: __('unit');
                @endphp
                <article class="receive-row" data-product-row>
                    <div class="receive-row-index" aria-hidden="true">{{ $index + 1 }}</div>

                    <div class="receive-row-body">
                        <div class="receive-row-fields">
                            <div class="receive-field receive-field-product">
                                <label class="ui-label">{{ __('Product') }} <span class="text-red-500">*</span></label>
                                <select name="items[{{ $index }}][product_id]" class="ui-input receive-control" data-product-select required>
                                    <option value="">{{ __('Select product') }}</option>
                                    @foreach ($products as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            data-unit="{{ $product->unit?->abbreviation ?? $product->unit?->name }}"
                                            data-cost="{{ $product->default_cost }}"
                                            data-pack-name="{{ $product->packName() }}"
                                            data-piece-name="{{ $product->pieceName() }}"
                                            data-pieces-per-carton="{{ $product->pieces_per_carton ?: 1 }}"
                                            data-base-qty-per-piece="{{ $product->base_qty_per_piece ?: 1 }}"
                                            data-pack-summary="{{ $product->packSummary() }}"
                                            data-tracks-expiry="{{ $product->tracks_expiry ? '1' : '0' }}"
                                            @selected((string) ($item['product_id'] ?? '') === (string) $product->id)
                                        >
                                            {{ $product->name }} ({{ $product->sku }})
                                        </option>
                                    @endforeach
                                </select>
                                <p class="receive-field-meta receive-pack-hint" data-pack-summary-display>
                                    {{ $selectedProduct?->packSummary() ?: __('Select a product') }}
                                </p>
                                @error("items.$index.product_id")
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div
                                class="receive-field receive-field-expiry"
                                data-expiry-field
                                @style(['display: none' => ! ($selectedProduct?->tracks_expiry || filled($item['expires_on'] ?? null))])
                            >
                                <label class="ui-label">{{ __('Expiry date') }} <span class="text-red-500">*</span></label>
                                <input
                                    type="date"
                                    name="items[{{ $index }}][expires_on]"
                                    value="{{ $item['expires_on'] ?? '' }}"
                                    class="ui-input receive-control"
                                    data-expiry-input
                                    @if ($selectedProduct?->tracks_expiry) required @endif
                                >
                                <p class="receive-field-meta" aria-hidden="true"></p>
                                @error("items.$index.expires_on")
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="receive-field receive-field-qty">
                                <label class="ui-label" data-pack-qty-label>
                                    {{ __(':pack', ['pack' => $packLabel]) }}
                                    <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="number"
                                    step="1"
                                    min="0"
                                    inputmode="numeric"
                                    name="items[{{ $index }}][entry_qty]"
                                    value="{{ $entryQty }}"
                                    class="ui-input receive-qty-input receive-control"
                                    data-receive-entry-qty
                                    placeholder="0"
                                >
                                <p class="receive-field-meta" aria-hidden="true"></p>
                                <input type="hidden" name="items[{{ $index }}][entry_unit]" value="ctn" data-receive-measure-key>
                                <input type="hidden" name="items[{{ $index }}][expected_quantity]" value="{{ $item['expected_quantity'] ?? $item['received_quantity'] ?? '' }}" data-expected-qty>
                                <input type="hidden" name="items[{{ $index }}][received_quantity]" value="{{ $item['received_quantity'] ?? '' }}" data-receive-base-qty>
                                <input type="hidden" name="items[{{ $index }}][unit_cost]" value="{{ $item['unit_cost'] ?? '' }}" data-unit-cost>
                                <input type="hidden" name="items[{{ $index }}][notes]" value="{{ $item['notes'] ?? '' }}">
                            </div>

                            <div class="receive-field receive-field-portion">
                                <label class="ui-label" data-receive-portion-label>
                                    {{ __('Portion (:unit)', ['unit' => $unitLabel]) }}
                                </label>
                                <input
                                    type="number"
                                    step="0.001"
                                    min="0"
                                    inputmode="decimal"
                                    name="items[{{ $index }}][entry_portion_qty]"
                                    value="{{ $entryPortion }}"
                                    class="ui-input receive-control"
                                    data-receive-portion-qty
                                    placeholder="0"
                                    title="{{ __('Optional leftover') }}"
                                >
                                <p class="receive-field-meta" aria-hidden="true"></p>
                            </div>

                            <div class="receive-field receive-field-result">
                                <label class="ui-label">{{ __('Stock will add') }}</label>
                                @include('shipments._receive-result', [
                                    'entryQty' => $entryQty,
                                    'entryPortion' => $entryPortion,
                                    'selectedProduct' => $selectedProduct,
                                ])
                                <p class="receive-field-meta" aria-hidden="true"></p>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="receive-row-remove" data-remove-product-row title="{{ __('Remove') }}">
                        <x-icon name="trash-2" :size="15" />
                    </button>

                    @error("items.$index.received_quantity")
                        <p class="receive-row-error">{{ $message }}</p>
                    @enderror
                </article>
            @endforeach
        </div>
    </section>

    {{-- Step 3: Labour & cost --}}
    <section class="shipment-block" data-step="3">
        <header class="shipment-block-head">
            <span class="shipment-block-badge">3</span>
            <div>
                <h3>{{ __('Labour & cost') }}</h3>
                <p>{{ __('Optional. Add unloaders and delivery expenses for this chalan.') }}</p>
            </div>
        </header>

        <div class="shipment-split">
            <div class="shipment-split-panel">
                <div class="shipment-split-head">
                    <h4>{{ __('Unloaders') }}</h4>
                    <x-button type="button" variant="ghost" size="sm" data-add-worker-row>
                        <x-icon name="plus" :size="14" /> {{ __('Add') }}
                    </x-button>
                </div>
                <div class="shipment-mini-rows" data-worker-rows>
                    @foreach ($oldWorkers as $index => $workerRow)
                        <div class="shipment-mini-row" data-worker-row>
                            <input type="text" name="workers[{{ $index }}][worker_name]" value="{{ $workerRow['worker_name'] ?? '' }}" class="ui-input" placeholder="{{ __('Name') }}">
                            <input type="text" name="workers[{{ $index }}][role]" value="{{ $workerRow['role'] ?? '' }}" class="ui-input" placeholder="{{ __('Role') }}">
                            <button type="button" class="shipment-mini-remove" data-remove-worker-row title="{{ __('Remove') }}">
                                <x-icon name="trash-2" :size="14" />
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="shipment-split-panel">
                <div class="shipment-split-head">
                    <h4>{{ __('Delivery expenses') }}</h4>
                    <x-button type="button" variant="ghost" size="sm" data-add-expense-row>
                        <x-icon name="plus" :size="14" /> {{ __('Add') }}
                    </x-button>
                </div>
                <div class="shipment-mini-rows" data-expense-rows>
                    @foreach ($oldExpenses as $index => $expenseRow)
                        <div class="shipment-mini-row shipment-mini-row-expense" data-expense-row>
                            <input type="text" name="expenses[{{ $index }}][title]" value="{{ $expenseRow['title'] ?? '' }}" class="ui-input" placeholder="{{ __('Expense') }}">
                            <input type="number" step="0.01" min="0" name="expenses[{{ $index }}][amount]" value="{{ $expenseRow['amount'] ?? '' }}" class="ui-input" placeholder="0.00" inputmode="decimal">
                            <input type="text" name="expenses[{{ $index }}][notes]" value="{{ $expenseRow['notes'] ?? '' }}" class="ui-input shipment-mini-notes" placeholder="{{ __('Note') }}">
                            <button type="button" class="shipment-mini-remove" data-remove-expense-row title="{{ __('Remove') }}">
                                <x-icon name="trash-2" :size="14" />
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="shipment-notes">
            <label class="ui-label" for="notes">{{ __('Notes') }}</label>
            <textarea id="notes" name="notes" rows="2" class="ui-input" placeholder="{{ __('Gate remarks, delays, special handling...') }}">{{ old('notes', $shipment->notes ?? '') }}</textarea>
        </div>
    </section>
</div>

<template data-product-row-template>
    <article class="receive-row" data-product-row>
        <div class="receive-row-index" aria-hidden="true">#</div>
        <div class="receive-row-body">
            <div class="receive-row-fields">
                <div class="receive-field receive-field-product">
                    <label class="ui-label">{{ __('Product') }} <span class="text-red-500">*</span></label>
                    <select name="items[__INDEX__][product_id]" class="ui-input receive-control" data-product-select required>
                        <option value="">{{ __('Select product') }}</option>
                        @foreach ($products as $product)
                            <option
                                value="{{ $product->id }}"
                                data-unit="{{ $product->unit?->abbreviation ?? $product->unit?->name }}"
                                data-cost="{{ $product->default_cost }}"
                                data-pack-name="{{ $product->packName() }}"
                                data-piece-name="{{ $product->pieceName() }}"
                                data-pieces-per-carton="{{ $product->pieces_per_carton ?: 1 }}"
                                data-base-qty-per-piece="{{ $product->base_qty_per_piece ?: 1 }}"
                                data-pack-summary="{{ $product->packSummary() }}"
                                data-tracks-expiry="{{ $product->tracks_expiry ? '1' : '0' }}"
                            >
                                {{ $product->name }} ({{ $product->sku }})
                            </option>
                        @endforeach
                    </select>
                    <p class="receive-field-meta receive-pack-hint" data-pack-summary-display>{{ __('Select a product') }}</p>
                </div>
                <div class="receive-field receive-field-expiry" data-expiry-field style="display:none">
                    <label class="ui-label">{{ __('Expiry date') }} <span class="text-red-500">*</span></label>
                    <input type="date" name="items[__INDEX__][expires_on]" class="ui-input receive-control" data-expiry-input>
                    <p class="receive-field-meta" aria-hidden="true"></p>
                </div>
                <div class="receive-field receive-field-qty">
                    <label class="ui-label" data-pack-qty-label>
                        {{ __(':pack', ['pack' => __('Pack')]) }}
                        <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="1" min="0" inputmode="numeric" name="items[__INDEX__][entry_qty]" class="ui-input receive-qty-input receive-control" data-receive-entry-qty placeholder="0">
                    <p class="receive-field-meta" aria-hidden="true"></p>
                    <input type="hidden" name="items[__INDEX__][entry_unit]" value="ctn" data-receive-measure-key>
                    <input type="hidden" name="items[__INDEX__][expected_quantity]" data-expected-qty>
                    <input type="hidden" name="items[__INDEX__][received_quantity]" data-receive-base-qty>
                    <input type="hidden" name="items[__INDEX__][unit_cost]" data-unit-cost>
                    <input type="hidden" name="items[__INDEX__][notes]" value="">
                </div>
                <div class="receive-field receive-field-portion">
                    <label class="ui-label" data-receive-portion-label>{{ __('Portion') }}</label>
                    <input type="number" step="0.001" min="0" inputmode="decimal" name="items[__INDEX__][entry_portion_qty]" class="ui-input receive-control" data-receive-portion-qty placeholder="0" title="{{ __('Optional leftover') }}">
                    <p class="receive-field-meta" aria-hidden="true"></p>
                </div>
                <div class="receive-field receive-field-result">
                    <label class="ui-label">{{ __('Stock will add') }}</label>
                    @include('shipments._receive-result')
                    <p class="receive-field-meta" aria-hidden="true"></p>
                </div>
            </div>
        </div>
        <button type="button" class="receive-row-remove" data-remove-product-row title="{{ __('Remove') }}">
            <x-icon name="trash-2" :size="15" />
        </button>
    </article>
</template>

<template data-worker-row-template>
    <div class="shipment-mini-row" data-worker-row>
        <input type="text" name="workers[__INDEX__][worker_name]" class="ui-input" placeholder="{{ __('Name') }}">
        <input type="text" name="workers[__INDEX__][role]" class="ui-input" placeholder="{{ __('Role') }}">
        <button type="button" class="shipment-mini-remove" data-remove-worker-row title="{{ __('Remove') }}">
            <x-icon name="trash-2" :size="14" />
        </button>
    </div>
</template>

<template data-expense-row-template>
    <div class="shipment-mini-row shipment-mini-row-expense" data-expense-row>
        <input type="text" name="expenses[__INDEX__][title]" class="ui-input" placeholder="{{ __('Expense') }}">
        <input type="number" step="0.01" min="0" name="expenses[__INDEX__][amount]" class="ui-input" placeholder="0.00" inputmode="decimal">
        <input type="text" name="expenses[__INDEX__][notes]" class="ui-input shipment-mini-notes" placeholder="{{ __('Note') }}">
        <button type="button" class="shipment-mini-remove" data-remove-expense-row title="{{ __('Remove') }}">
            <x-icon name="trash-2" :size="14" />
        </button>
    </div>
</template>
