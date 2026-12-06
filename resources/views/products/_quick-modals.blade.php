<x-quick-create-modal
    id="quick-category-modal"
    :title="__('Add category')"
    :subtitle="__('Create a category without leaving this page.')"
>
    <form
        method="POST"
        action="{{ route('product-categories.store') }}"
        class="space-y-2.5"
        data-quick-create-form="category"
        data-target-select="[data-category-select]"
    >
        @csrf
        <input type="hidden" name="is_active" value="1">
        <x-form.input
            id="quick_category_name"
            name="name"
            :label="__('Category Name')"
            required
            :placeholder="__('e.g. Rice & Grains')"
            autocomplete="off"
        />
        <x-form.textarea
            id="quick_category_description"
            name="description"
            :label="__('Description')"
            rows="2"
            :placeholder="__('Optional')"
        />
        <p class="ui-modal-error" data-quick-create-error hidden></p>
        <div class="form-actions !mt-1">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="quick-category-modal">{{ __('Cancel') }}</x-button>
            <x-button type="submit" size="sm">
                <x-icon name="plus" :size="13" />
                {{ __('Save Category') }}
            </x-button>
        </div>
    </form>
</x-quick-create-modal>

<x-quick-create-modal
    id="quick-brand-modal"
    :title="__('Add brand')"
    :subtitle="__('Create a brand without leaving this page.')"
>
    <form
        method="POST"
        action="{{ route('product-brands.store') }}"
        class="space-y-2.5"
        data-quick-create-form="brand"
        data-target-select="[data-brand-select]"
    >
        @csrf
        <input type="hidden" name="is_active" value="1">
        <x-form.input
            id="quick_brand_name"
            name="name"
            :label="__('Brand Name')"
            required
            :placeholder="__('e.g. Rupchanda')"
            autocomplete="off"
        />
        <p class="ui-modal-error" data-quick-create-error hidden></p>
        <div class="form-actions !mt-1">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="quick-brand-modal">{{ __('Cancel') }}</x-button>
            <x-button type="submit" size="sm">
                <x-icon name="plus" :size="13" />
                {{ __('Save Brand') }}
            </x-button>
        </div>
    </form>
</x-quick-create-modal>

<x-quick-create-modal
    id="quick-unit-modal"
    :title="__('Add unit')"
    :subtitle="__('Create a unit without leaving this page.')"
>
    <form
        method="POST"
        action="{{ route('product-units.store') }}"
        class="space-y-2.5"
        data-quick-create-form="unit"
        data-target-select="[data-unit-select]"
    >
        @csrf
        <input type="hidden" name="is_active" value="1">
        <x-form.input
            id="quick_unit_name"
            name="name"
            :label="__('Unit Name')"
            required
            :placeholder="__('e.g. Kilogram')"
            autocomplete="off"
        />
        <x-form.input
            id="quick_unit_abbreviation"
            name="abbreviation"
            :label="__('Abbreviation')"
            required
            :placeholder="__('e.g. kg')"
            class="uppercase"
            autocomplete="off"
        />
        <p class="ui-modal-error" data-quick-create-error hidden></p>
        <div class="form-actions !mt-1">
            <x-button type="button" variant="ghost" size="sm" data-modal-close="quick-unit-modal">{{ __('Cancel') }}</x-button>
            <x-button type="submit" size="sm">
                <x-icon name="plus" :size="13" />
                {{ __('Save Unit') }}
            </x-button>
        </div>
    </form>
</x-quick-create-modal>
