@props(['worker' => null, 'locations'])

@php
    $worker = $worker ?? new \App\Models\Worker(['is_active' => true]);
@endphp

<div class="form-grid form-grid-2">
    <x-form.input name="name" :label="__('Worker Name')" :value="old('name', $worker->name)" required :placeholder="__('Full name')" />
    <x-form.input
        name="phone"
        type="tel"
        inputmode="numeric"
        autocomplete="tel"
        maxlength="11"
        pattern="01[3-9][0-9]{8}"
        data-mobile-input
        :label="__('Mobile Number')"
        :value="old('phone', $worker->phone)"
        :placeholder="__('e.g. 01712-345678')"
    />
    <div>
        <div class="field-label-row">
            <label for="worker_location_id" class="ui-label mb-0">
                {{ __('Primary Location') }} <span class="text-red-500">*</span>
            </label>
            @if (auth()->user()?->hasPermission('locations.manage'))
                <button type="button" class="field-add-btn" data-modal-open="quick-location-modal" title="{{ __('Add location') }}">
                    <x-icon name="plus" :size="13" />
                </button>
            @endif
        </div>
        <select
            id="worker_location_id"
            name="location_id"
            class="ui-input {{ $errors->has('location_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20' : '' }}"
            data-location-select
            required
        >
            <option value="">{{ __('Select location') }}</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) old('location_id', $worker->location_id) === (string) $location->id)>
                    {{ $location->name }}@if($location->code) ({{ $location->code }})@endif
                </option>
            @endforeach
        </select>
        @error('location_id')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <x-form.input name="position" :label="__('Worker Type')" :value="old('position', $worker->position)" :placeholder="__('e.g. Loader, Store Keeper')" />
    <x-form.input name="daily_wage" :label="__('Daily Wage (optional)')" type="number" step="0.01" min="0" :value="old('daily_wage', $worker->daily_wage)" />
    <x-form.input name="joined_at" :label="__('Joined Date')" type="date" :value="old('joined_at', $worker->joined_at?->format('Y-m-d'))" />
    <x-form.select name="is_active" :label="__('Status')" required>
        <option value="1" @selected((string) old('is_active', $worker->is_active ? '1' : '0') === '1')>{{ __('Active') }}</option>
        <option value="0" @selected((string) old('is_active', $worker->is_active ? '1' : '0') === '0')>{{ __('Inactive') }}</option>
    </x-form.select>
    <div class="md:col-span-2">
        <x-form.textarea name="address" :label="__('Address')" :value="old('address', $worker->address)" rows="2" />
    </div>
    <div class="md:col-span-2">
        <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes', $worker->notes)" rows="3" />
    </div>
</div>