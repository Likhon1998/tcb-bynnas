@props([
    'location' => null,
])

@php
    $location = $location ?? new \App\Models\Location(['is_active' => true]);
@endphp

<div class="form-grid form-grid-2">
    <x-form.input
        name="name"
        :label="__('Location Name')"
        :value="old('name', $location->name)"
        required
        :placeholder="__('e.g. TCB Central Depot')"
    />

    <x-form.input
        name="code"
        :label="__('Location Code')"
        :value="old('code', $location->code)"
        required
        :placeholder="__('e.g. LOC-CENTRAL')"
        class="uppercase"
    />

    <x-form.input
        name="address"
        :label="__('Address')"
        :value="old('address', $location->address)"
        :placeholder="__('Street address')"
    />

    <x-form.input
        name="city"
        :label="__('City')"
        :value="old('city', $location->city)"
        :placeholder="__('City / area')"
    />

    <x-form.input
        name="contact_person"
        :label="__('Contact Person')"
        :value="old('contact_person', $location->contact_person)"
        :placeholder="__('Responsible person')"
    />

    <x-form.input
        name="contact_number"
        :label="__('Contact Number')"
        :value="old('contact_number', $location->contact_number)"
        placeholder="01XXXXXXXXX"
    />

    <x-form.select name="is_active" :label="__('Status')" required>
        <option value="1" @selected((string) old('is_active', $location->is_active ? '1' : '0') === '1')>{{ __('Active') }}</option>
        <option value="0" @selected((string) old('is_active', $location->is_active ? '1' : '0') === '0')>{{ __('Inactive') }}</option>
    </x-form.select>

    <div class="md:col-span-2">
        <x-form.textarea
            name="description"
            :label="__('Description')"
            :value="old('description', $location->description)"
            rows="4"
            :placeholder="__('Notes about this independent business location')"
        />
    </div>
</div>