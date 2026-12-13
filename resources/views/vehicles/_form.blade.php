@props([
    'vehicle' => null,
    'drivers',
])

@php
    $vehicle = $vehicle ?? new \App\Models\Vehicle(['is_active' => true]);
@endphp

<div class="form-grid form-grid-2">
    <x-form.input
        name="plate_number"
        :label="__('Registration Number')"
        :value="old('plate_number', $vehicle->plate_number)"
        required
        placeholder="{{ __('e.g. DHAKA-MA-11-1234') }}"
        class="uppercase"
    />

    <x-form.input
        name="type"
        :label="__('Vehicle Type')"
        :value="old('type', $vehicle->type)"
        required
        :placeholder="__('e.g. Truck, Pickup, Van')"
    />

    <x-form.input
        name="name"
        :label="__('Display Name')"
        :value="old('name', $vehicle->name)"
        :placeholder="__('Optional friendly name')"
    />

    <x-form.input
        name="capacity"
        type="number"
        :label="__('Capacity')"
        :value="old('capacity', $vehicle->capacity)"
        step="0.001"
        min="0"
        :placeholder="__('Optional')"
    />

    <x-form.driver-select
        name="default_driver_id"
        :label="__('Default Driver')"
        :value="old('default_driver_id', $vehicle->default_driver_id)"
        :drivers="$drivers"
        :placeholder="__('Optional default driver')"
        :required="false"
        :hint="__('Optional preference only. Shipments still require selecting the actual driver used.')"
    />

    <x-form.select name="is_active" :label="__('Status')" required>
        <option value="1" @selected((string) old('is_active', $vehicle->is_active ? '1' : '0') === '1')>{{ __('Active') }}</option>
        <option value="0" @selected((string) old('is_active', $vehicle->is_active ? '1' : '0') === '0')>{{ __('Inactive') }}</option>
    </x-form.select>

    <div class="md:col-span-2">
        <x-form.textarea
            name="notes"
            :label="__('Description')"
            :value="old('notes', $vehicle->notes)"
            rows="4"
            :placeholder="__('Vehicle description / notes')"
        />
    </div>
</div>

<p class="mt-4 rounded-2xl bg-accent-mint/70 px-4 py-3 text-xs font-medium text-accent-mint-ink">
    {{ __('Default driver is optional. Shipments always store the actual driver and vehicle used for that trip.') }}
</p>