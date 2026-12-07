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
        ])->values()->all();
    }
    $oldItems = $oldItems ?: [['product_id' => '', 'expected_quantity' => '', 'received_quantity' => '', 'unit_cost' => '', 'notes' => '']];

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
        ['title' => __('Delivery charge'), 'amount' => '', 'notes' => ''],
        ['title' => __('Unloading labour'), 'amount' => '', 'notes' => ''],
        ['title' => __('Other expense'), 'amount' => '', 'notes' => ''],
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
    class="space-y-6"
    data-shipment-form
    data-products='@json($productOptions)'
    data-pack-qty-label="{{ __('How many :pack arrived?') }}"
>
    <div class="form-grid form-grid-2">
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

        <div class="md:col-span-2">
            <x-form.input
                name="responsible_person"
                :label="__('Responsible persons')"
                :value="old('responsible_person', $shipment->responsible_person ?? '')"
                :placeholder="__('Type multiple names, separated by comma')"
            />
            <p class="mt-1 text-[11px] font-medium text-ink-muted">{{ __('Example: Karim, Rahim, Store Helper') }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-sidebar-border bg-surface/60 p-4">
        <div class="mb-4">
            <h3 class="text-sm font-extrabold text-ink">{{ __('Transport') }}</h3>
            <p class="text-xs font-medium text-ink-muted">{{ __("Type today's driver and truck details on this chalan. No separate fleet list needed.") }}</p>
        </div>
        <div class="form-grid form-grid-2">
            <x-form.input
                name="driver_name"
                :label="__('Driver')"
                :value="old('driver_name', $shipment->driver_name ?? '')"
                :placeholder="__('Driver name')"
            />
            <x-form.input
                name="driver_phone"
                type="tel"
                inputmode="numeric"
                autocomplete="tel"
                maxlength="11"
                pattern="01[3-9][0-9]{8}"
                data-mobile-input
                :label="__('Driver Mobile')"
                :value="old('driver_phone', $shipment->driver_phone ?? '')"
                :placeholder="__('e.g. 01712-345678')"
            />
            <x-form.input
                name="vehicle_registration"
                :label="__('Truck / Vehicle No.')"
                :value="old('vehicle_registration', $shipment->vehicle_registration ?? '')"
                :placeholder="__('e.g. Dhaka Metro-Ga-12-3456')"
            />
            <x-form.input
                name="vehicle_type"
                :label="__('Vehicle Type')"
                :value="old('vehicle_type', $shipment->vehicle_type ?? '')"
                :placeholder="__('e.g. Truck, Pickup, Van')"
            />
            <x-form.input
                name="supplier_name"
                :label="__('Supplier (optional)')"
                :value="old('supplier_name', $shipment->supplier_name ?? '')"
                class="md:col-span-2"
            />
        </div>
    </div>

    <div class="rounded-2xl border border-sidebar-border p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-ink">{{ __('Products from truck') }}</h3>
                <p class="text-xs font-medium text-ink-muted">{{ __('Only 2 steps: choose product, type how many packs arrived.') }}</p>
            </div>
            <x-button type="button" variant="secondary" size="sm" data-add-product-row>
                <x-icon name="plus" :size="14" /> {{ __('Add product') }}
            </x-button>
        </div>

        @error('items')
            <p class="mb-3 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror

        <div class="space-y-3" data-product-rows>
            @foreach ($oldItems as $index => $item)
                @php
                    $selectedProduct = $products->firstWhere('id', $item['product_id'] ?? null);
                    $packFactor = $selectedProduct
                        ? max(1, (int) $selectedProduct->pieces_per_carton) * max(0.001, (float) $selectedProduct->base_qty_per_piece)
                        : 1;
                    $entryQty = $item['entry_qty'] ?? (
                        isset($item['received_quantity']) && $packFactor > 0
                            ? round(((float) $item['received_quantity']) / $packFactor, 3)
                            : ''
                    );
                    $packLabel = $selectedProduct?->packName() ?: __('Pack');
                    $unitLabel = $selectedProduct?->unit?->abbreviation ?: '';
                @endphp
                <div class="receive-row" data-product-row>
                    <div class="receive-row-top">
                        <div class="min-w-0 flex-1">
                            <label class="ui-label">{{ __('Product') }} <span class="text-red-500">*</span></label>
                            <select name="items[{{ $index }}][product_id]" class="ui-input" data-product-select required>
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
                                        @selected((string) ($item['product_id'] ?? '') === (string) $product->id)
                                    >
                                        {{ $product->name }} ({{ $product->sku }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="receive-pack-hint" data-pack-summary-display>
                                {{ $selectedProduct?->packSummary() ?: __('Select a product') }}
                            </p>
                            @error("items.$index.product_id")
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="button" class="receive-row-remove" data-remove-product-row title="{{ __('Remove') }}">
                            <x-icon name="trash-2" :size="16" />
                        </button>
                    </div>

                    <div class="receive-row-main">
                        <div>
                            <label class="ui-label" data-pack-qty-label>
                                {{ __('How many :pack arrived?', ['pack' => $packLabel]) }}
                                <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="number"
                                step="1"
                                min="0"
                                name="items[{{ $index }}][entry_qty]"
                                value="{{ $entryQty }}"
                                class="ui-input receive-qty-input"
                                data-receive-entry-qty
                                placeholder="0"
                                required
                            >
                            <input type="hidden" name="items[{{ $index }}][entry_unit]" value="ctn" data-receive-measure-key>
                            <input type="hidden" name="items[{{ $index }}][expected_quantity]" value="{{ $item['expected_quantity'] ?? $item['received_quantity'] ?? '' }}" data-expected-qty>
                            <input type="hidden" name="items[{{ $index }}][received_quantity]" value="{{ $item['received_quantity'] ?? '' }}" data-receive-base-qty required>
                            <input type="hidden" name="items[{{ $index }}][unit_cost]" value="{{ $item['unit_cost'] ?? '' }}" data-unit-cost>
                            <input type="hidden" name="items[{{ $index }}][notes]" value="{{ $item['notes'] ?? '' }}">
                        </div>

                        <div class="receive-result" data-receive-result>
                            <p class="receive-result-label">{{ __('Stock will add') }}</p>
                            <p class="receive-result-value">
                                <span data-receive-result-qty>{{ $item['received_quantity'] !== '' && $item['received_quantity'] !== null ? number_format((float) $item['received_quantity'], 3) : '—' }}</span>
                                <span data-unit-display>{{ $unitLabel }}</span>
                            </p>
                        </div>
                    </div>
                    @error("items.$index.received_quantity")
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-sidebar-border p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-ink">{{ __('Unloaders') }}</h3>
                <p class="text-xs font-medium text-ink-muted">{{ __('Write the names of people who unloaded today. They change daily — no master list.') }}</p>
            </div>
            <x-button type="button" variant="secondary" size="sm" data-add-worker-row>
                <x-icon name="plus" :size="14" /> {{ __('Add unloader') }}
            </x-button>
        </div>

        <div class="space-y-3" data-worker-rows>
            @foreach ($oldWorkers as $index => $workerRow)
                <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.4fr_1fr_auto]" data-worker-row>
                    <div>
                        <label class="ui-label">{{ __('Name') }}</label>
                        <input type="text" name="workers[{{ $index }}][worker_name]" value="{{ $workerRow['worker_name'] ?? '' }}" class="ui-input" placeholder="{{ __('Unloader name') }}">
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Responsibility') }}</label>
                        <input type="text" name="workers[{{ $index }}][role]" value="{{ $workerRow['role'] ?? '' }}" class="ui-input" placeholder="{{ __('e.g. Unloading') }}">
                    </div>
                    <div class="flex items-end">
                        <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-worker-row title="{{ __('Remove') }}">
                            <x-icon name="trash-2" :size="16" />
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-sidebar-border p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-ink">{{ __('Delivery expenses') }}</h3>
                <p class="text-xs font-medium text-ink-muted">{{ __('List delivery charge, labour and every other cost for this delivery.') }}</p>
            </div>
            <x-button type="button" variant="secondary" size="sm" data-add-expense-row>
                <x-icon name="plus" :size="14" /> {{ __('Add expense') }}
            </x-button>
        </div>

        <div class="space-y-3" data-expense-rows>
            @foreach ($oldExpenses as $index => $expenseRow)
                <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.3fr_0.7fr_1fr_auto]" data-expense-row>
                    <div>
                        <label class="ui-label">{{ __('Expense name') }}</label>
                        <input type="text" name="expenses[{{ $index }}][title]" value="{{ $expenseRow['title'] ?? '' }}" class="ui-input" placeholder="{{ __('e.g. Delivery charge') }}">
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Amount') }}</label>
                        <input type="number" step="0.01" min="0" name="expenses[{{ $index }}][amount]" value="{{ $expenseRow['amount'] ?? '' }}" class="ui-input" placeholder="0.00" inputmode="decimal">
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Notes') }}</label>
                        <input type="text" name="expenses[{{ $index }}][notes]" value="{{ $expenseRow['notes'] ?? '' }}" class="ui-input" placeholder="{{ __('Optional') }}">
                    </div>
                    <div class="flex items-end">
                        <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-expense-row title="{{ __('Remove') }}">
                            <x-icon name="trash-2" :size="16" />
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <x-form.textarea
        name="notes"
        :label="__('Shipment Notes')"
        :value="old('notes', $shipment->notes ?? '')"
        rows="3"
        :placeholder="__('Gate remarks, delays, special handling...')"
    />
</div>

<template data-product-row-template>
    <div class="receive-row" data-product-row>
        <div class="receive-row-top">
            <div class="min-w-0 flex-1">
                <label class="ui-label">{{ __('Product') }} <span class="text-red-500">*</span></label>
                <select name="items[__INDEX__][product_id]" class="ui-input" data-product-select required>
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
                        >
                            {{ $product->name }} ({{ $product->sku }})
                        </option>
                    @endforeach
                </select>
                <p class="receive-pack-hint" data-pack-summary-display>{{ __('Select a product') }}</p>
            </div>
            <button type="button" class="receive-row-remove" data-remove-product-row title="{{ __('Remove') }}">
                <x-icon name="trash-2" :size="16" />
            </button>
        </div>

        <div class="receive-row-main">
            <div>
                <label class="ui-label" data-pack-qty-label>
                    {{ __('How many :pack arrived?', ['pack' => __('Pack')]) }}
                    <span class="text-red-500">*</span>
                </label>
                <input type="number" step="1" min="0" name="items[__INDEX__][entry_qty]" class="ui-input receive-qty-input" data-receive-entry-qty placeholder="0" required>
                <input type="hidden" name="items[__INDEX__][entry_unit]" value="ctn" data-receive-measure-key>
                <input type="hidden" name="items[__INDEX__][expected_quantity]" data-expected-qty>
                <input type="hidden" name="items[__INDEX__][received_quantity]" data-receive-base-qty required>
                <input type="hidden" name="items[__INDEX__][unit_cost]" data-unit-cost>
                <input type="hidden" name="items[__INDEX__][notes]" value="">
            </div>
            <div class="receive-result" data-receive-result>
                <p class="receive-result-label">{{ __('Stock will add') }}</p>
                <p class="receive-result-value">
                    <span data-receive-result-qty>—</span>
                    <span data-unit-display></span>
                </p>
            </div>
        </div>
    </div>
</template>

<template data-worker-row-template>
    <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.4fr_1fr_auto]" data-worker-row>
        <div>
            <label class="ui-label">{{ __('Name') }}</label>
            <input type="text" name="workers[__INDEX__][worker_name]" class="ui-input" placeholder="{{ __('Unloader name') }}">
        </div>
        <div>
            <label class="ui-label">{{ __('Responsibility') }}</label>
            <input type="text" name="workers[__INDEX__][role]" class="ui-input" placeholder="{{ __('e.g. Unloading') }}">
        </div>
        <div class="flex items-end">
            <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-worker-row title="{{ __('Remove') }}">
                <x-icon name="trash-2" :size="16" />
            </button>
        </div>
    </div>
</template>

<template data-expense-row-template>
    <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.3fr_0.7fr_1fr_auto]" data-expense-row>
        <div>
            <label class="ui-label">{{ __('Expense name') }}</label>
            <input type="text" name="expenses[__INDEX__][title]" class="ui-input" placeholder="{{ __('e.g. Delivery charge') }}">
        </div>
        <div>
            <label class="ui-label">{{ __('Amount') }}</label>
            <input type="number" step="0.01" min="0" name="expenses[__INDEX__][amount]" class="ui-input" placeholder="0.00" inputmode="decimal">
        </div>
        <div>
            <label class="ui-label">{{ __('Notes') }}</label>
            <input type="text" name="expenses[__INDEX__][notes]" class="ui-input" placeholder="{{ __('Optional') }}">
        </div>
        <div class="flex items-end">
            <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-expense-row title="{{ __('Remove') }}">
                <x-icon name="trash-2" :size="16" />
            </button>
        </div>
    </div>
</template>
