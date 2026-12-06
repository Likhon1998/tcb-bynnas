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
            'worker_id' => $row->worker_id,
            'role' => $row->role,
            'wage_amount' => $row->wage_amount,
        ])->values()->all();
    }
    $oldWorkers = $oldWorkers ?: [['worker_id' => '', 'role' => '', 'wage_amount' => '']];

    $productOptions = $products->map(fn ($product) => [
        'id' => $product->id,
        'label' => $product->name.' ('.$product->sku.')',
        'unit' => $product->unit?->abbreviation ?? $product->unit?->name ?? '',
        'cost' => (float) $product->default_cost,
    ])->values();

    $workerOptions = $workers->map(fn ($worker) => [
        'id' => $worker->id,
        'label' => $worker->name.($worker->location ? ' — '.$worker->location->name : ''),
        'role' => $worker->position,
        'wage' => (float) ($worker->daily_wage ?? 0),
        'location' => $worker->location?->name,
    ])->values();
@endphp

<div
    class="space-y-6"
    data-shipment-form
    data-products='@json($productOptions)'
    data-workers='@json($workerOptions)'
>
    <div class="form-grid form-grid-2">
        <x-form.select name="location_id" :label="__('Location')" :required="true">
            <option value="">{{ __('Select location') }}</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) old('location_id', $shipment->location_id ?? '') === (string) $location->id)>
                    {{ $location->name }}
                </option>
            @endforeach
        </x-form.select>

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
            :label="__('Responsible Person')"
            :value="old('responsible_person', $shipment->responsible_person ?? '')"
            :placeholder="__('Site supervisor / receiver')"
        />
    </div>

    <div class="rounded-2xl border border-sidebar-border bg-surface/60 p-4">
        <div class="mb-4">
            <h3 class="text-sm font-extrabold text-ink">{{ __('Transport') }}</h3>
            <p class="text-xs font-medium text-ink-muted">{{ __('Driver and vehicle are stored as snapshots on the shipment.') }}</p>
        </div>
        <div class="form-grid form-grid-2">
            <x-form.vehicle-select
                name="vehicle_id"
                :value="old('vehicle_id', $shipment->vehicle_id ?? '')"
                :vehicles="$vehicles"
            />
            <x-form.driver-select
                name="driver_id"
                :value="old('driver_id', $shipment->driver_id ?? '')"
                :drivers="$drivers"
            />
            @php
                $selectedDriverId = old('driver_id', $shipment->driver_id ?? null);
                $selectedVehicleId = old('vehicle_id', $shipment->vehicle_id ?? null);
                $selectedDriver = $drivers->firstWhere('id', $selectedDriverId);
                $selectedVehicle = $vehicles->firstWhere('id', $selectedVehicleId);
            @endphp
            <div>
                <label class="ui-label">{{ __('Driver Mobile') }}</label>
                <input type="text" class="ui-input bg-white" data-driver-phone-display readonly placeholder="{{ __('Auto-filled from driver') }}" value="{{ $selectedDriver?->phone ?? ($shipment->driver_phone ?? '') }}">
            </div>
            <div>
                <label class="ui-label">{{ __('Vehicle Type') }}</label>
                <input type="text" class="ui-input bg-white" data-vehicle-type-display readonly placeholder="{{ __('Auto-filled from vehicle') }}" value="{{ $selectedVehicle?->type ?? ($shipment->vehicle_type ?? '') }}">
            </div>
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
                <h3 class="text-sm font-extrabold text-ink">{{ __('Products') }}</h3>
                <p class="text-xs font-medium text-ink-muted">{{ __('Add multiple products. Stock increases only after receiving is confirmed.') }}</p>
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
                <div class="grid gap-3 rounded-2xl bg-surface p-3 lg:grid-cols-[1.4fr_0.7fr_0.7fr_0.6fr_1fr_auto]" data-product-row>
                    <div>
                        <label class="ui-label">{{ __('Product') }} <span class="text-red-500">*</span></label>
                        <select name="items[{{ $index }}][product_id]" class="ui-input" data-product-select required>
                            <option value="">{{ __('Select product') }}</option>
                            @foreach ($products as $product)
                                <option
                                    value="{{ $product->id }}"
                                    data-unit="{{ $product->unit?->abbreviation ?? $product->unit?->name }}"
                                    data-cost="{{ $product->default_cost }}"
                                    @selected((string) ($item['product_id'] ?? '') === (string) $product->id)
                                >
                                    {{ $product->name }} ({{ $product->sku }})
                                </option>
                            @endforeach
                        </select>
                        @error("items.$index.product_id")
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Expected Qty') }}</label>
                        <input type="number" step="0.001" min="0" name="items[{{ $index }}][expected_quantity]" value="{{ $item['expected_quantity'] ?? '' }}" class="ui-input" placeholder="{{ __('Optional') }}">
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Received Qty') }} <span class="text-red-500">*</span></label>
                        <input type="number" step="0.001" min="0" name="items[{{ $index }}][received_quantity]" value="{{ $item['received_quantity'] ?? '' }}" class="ui-input" required>
                        @error("items.$index.received_quantity")
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Unit') }}</label>
                        <input type="text" class="ui-input bg-white" data-unit-display readonly value="{{ $products->firstWhere('id', $item['product_id'] ?? null)?->unit?->abbreviation ?? '' }}">
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Line notes') }}</label>
                        <input type="text" name="items[{{ $index }}][notes]" value="{{ $item['notes'] ?? '' }}" class="ui-input" placeholder="{{ __('Optional') }}">
                        <input type="hidden" name="items[{{ $index }}][unit_cost]" value="{{ $item['unit_cost'] ?? '' }}" data-unit-cost>
                    </div>
                    <div class="flex items-end">
                        <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-product-row title="{{ __('Remove') }}">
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
                <h3 class="text-sm font-extrabold text-ink">{{ __('Workers') }}</h3>
                <p class="text-xs font-medium text-ink-muted">{{ __('Select workforce present for unloading and receiving.') }}</p>
            </div>
            <x-button type="button" variant="secondary" size="sm" data-add-worker-row>
                <x-icon name="plus" :size="14" /> {{ __('Add worker') }}
            </x-button>
        </div>

        <div class="space-y-3" data-worker-rows>
            @foreach ($oldWorkers as $index => $workerRow)
                <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.4fr_1fr_0.7fr_auto]" data-worker-row>
                    <div>
                        <label class="ui-label">{{ __('Worker') }}</label>
                        <select name="workers[{{ $index }}][worker_id]" class="ui-input" data-worker-select>
                            <option value="">{{ __('Select worker') }}</option>
                            @foreach ($workers as $worker)
                                <option
                                    value="{{ $worker->id }}"
                                    data-role="{{ $worker->position }}"
                                    data-wage="{{ $worker->daily_wage }}"
                                    data-location="{{ $worker->location?->name }}"
                                    @selected((string) ($workerRow['worker_id'] ?? '') === (string) $worker->id)
                                >
                                    {{ $worker->name }}@if($worker->location) — {{ $worker->location->name }}@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Responsibility') }}</label>
                        <input type="text" name="workers[{{ $index }}][role]" value="{{ $workerRow['role'] ?? '' }}" class="ui-input" data-worker-role placeholder="{{ __('e.g. Unloading') }}">
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Location') }}</label>
                        <input type="text" class="ui-input bg-white" data-worker-location readonly value="{{ $workers->firstWhere('id', $workerRow['worker_id'] ?? null)?->location?->name ?? '' }}">
                        <input type="hidden" name="workers[{{ $index }}][wage_amount]" value="{{ $workerRow['wage_amount'] ?? '' }}" data-worker-wage>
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

    <x-form.textarea
        name="notes"
        :label="__('Shipment Notes')"
        :value="old('notes', $shipment->notes ?? '')"
        rows="3"
        :placeholder="__('Gate remarks, delays, special handling...')"
    />
</div>

<template data-product-row-template>
    <div class="grid gap-3 rounded-2xl bg-surface p-3 lg:grid-cols-[1.4fr_0.7fr_0.7fr_0.6fr_1fr_auto]" data-product-row>
        <div>
            <label class="ui-label">{{ __('Product') }} <span class="text-red-500">*</span></label>
            <select name="items[__INDEX__][product_id]" class="ui-input" data-product-select required>
                <option value="">{{ __('Select product') }}</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" data-unit="{{ $product->unit?->abbreviation ?? $product->unit?->name }}" data-cost="{{ $product->default_cost }}">
                        {{ $product->name }} ({{ $product->sku }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="ui-label">{{ __('Expected Qty') }}</label>
            <input type="number" step="0.001" min="0" name="items[__INDEX__][expected_quantity]" class="ui-input" placeholder="{{ __('Optional') }}">
        </div>
        <div>
            <label class="ui-label">{{ __('Received Qty') }} <span class="text-red-500">*</span></label>
            <input type="number" step="0.001" min="0" name="items[__INDEX__][received_quantity]" class="ui-input" required>
        </div>
        <div>
            <label class="ui-label">{{ __('Unit') }}</label>
            <input type="text" class="ui-input bg-white" data-unit-display readonly>
        </div>
        <div>
            <label class="ui-label">{{ __('Line notes') }}</label>
            <input type="text" name="items[__INDEX__][notes]" class="ui-input" placeholder="{{ __('Optional') }}">
            <input type="hidden" name="items[__INDEX__][unit_cost]" data-unit-cost>
        </div>
        <div class="flex items-end">
            <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-product-row title="{{ __('Remove') }}">
                <x-icon name="trash-2" :size="16" />
            </button>
        </div>
    </div>
</template>

<template data-worker-row-template>
    <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.4fr_1fr_0.7fr_auto]" data-worker-row>
        <div>
            <label class="ui-label">{{ __('Worker') }}</label>
            <select name="workers[__INDEX__][worker_id]" class="ui-input" data-worker-select>
                <option value="">{{ __('Select worker') }}</option>
                @foreach ($workers as $worker)
                    <option value="{{ $worker->id }}" data-role="{{ $worker->position }}" data-wage="{{ $worker->daily_wage }}" data-location="{{ $worker->location?->name }}">
                        {{ $worker->name }}@if($worker->location) — {{ $worker->location->name }}@endif
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="ui-label">{{ __('Responsibility') }}</label>
            <input type="text" name="workers[__INDEX__][role]" class="ui-input" data-worker-role placeholder="{{ __('e.g. Unloading') }}">
        </div>
        <div>
            <label class="ui-label">{{ __('Location') }}</label>
            <input type="text" class="ui-input bg-white" data-worker-location readonly>
            <input type="hidden" name="workers[__INDEX__][wage_amount]" data-worker-wage>
        </div>
        <div class="flex items-end">
            <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white hover:text-ink" data-remove-worker-row title="{{ __('Remove') }}">
                <x-icon name="trash-2" :size="16" />
            </button>
        </div>
    </div>
</template>
