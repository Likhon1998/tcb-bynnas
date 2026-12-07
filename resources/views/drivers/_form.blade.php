@props(['driver' => null])

@php
    $driver = $driver ?? new \App\Models\Driver(['is_active' => true]);
@endphp

<div class="form-grid form-grid-2">
    <x-form.input name="name" :label="__('Driver Name')" :value="old('name', $driver->name)" required :placeholder="__('Full name')" />
    <x-form.input
        name="phone"
        type="tel"
        inputmode="numeric"
        autocomplete="tel"
        maxlength="11"
        pattern="01[3-9][0-9]{8}"
        data-mobile-input
        :label="__('Mobile Number')"
        :value="old('phone', $driver->phone)"
        required
        :placeholder="__('e.g. 01712-345678')"
    />
    <x-form.input name="license_number" :label="__('License Number')" :value="old('license_number', $driver->license_number)" :placeholder="__('Optional identification')" />
    <x-form.input name="nid_number" :label="__('NID Number')" :value="old('nid_number', $driver->nid_number)" :placeholder="__('Optional identification')" />
    <x-form.select name="is_active" :label="__('Status')" required>
        <option value="1" @selected((string) old('is_active', $driver->is_active ? '1' : '0') === '1')>{{ __('Active') }}</option>
        <option value="0" @selected((string) old('is_active', $driver->is_active ? '1' : '0') === '0')>{{ __('Inactive') }}</option>
    </x-form.select>
    <div class="md:col-span-2">
        <x-form.textarea name="address" :label="__('Address')" :value="old('address', $driver->address)" rows="3" />
    </div>
    <div class="md:col-span-2">
        <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes', $driver->notes)" rows="3" :placeholder="__('Optional notes')" />
    </div>
</div>