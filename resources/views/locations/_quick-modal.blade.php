<x-quick-create-modal
    id="quick-location-modal"
    :title="__('Add location')"
    :subtitle="__('Create a location without leaving this page.')"
>
    <form
        method="POST"
        action="{{ route('locations.store') }}"
        class="space-y-2.5"
        data-quick-create-form="location"
        data-target-select="[data-location-select], [data-user-location-select]"
    >
        @csrf
        <input type="hidden" name="is_active" value="1">
        <input type="hidden" name="_wants_json" value="1">
        <x-form.input
            id="quick_location_name"
            name="name"
            :label="__('Location Name')"
            required
            :placeholder="__('e.g. TCB Central Depot')"
            autocomplete="off"
        />
        <x-form.input
            id="quick_location_code"
            name="code"
            :label="__('Location Code')"
            required
            :placeholder="__('e.g. LOC-CENTRAL')"
            class="uppercase"
            autocomplete="off"
        />
        <p class="ui-modal-error" data-quick-create-error hidden></p>
        <div class="form-actions !mt-1">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="quick-location-modal">{{ __('Cancel') }}</x-button>
            <x-button type="submit" size="sm">
                <x-icon name="plus" :size="13" />
                {{ __('Save Location') }}
            </x-button>
        </div>
    </form>
</x-quick-create-modal>
