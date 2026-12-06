@props([
    'product' => null,
    'categories',
    'units',
    'brands' => collect(),
])

@php
    $product = $product ?? new \App\Models\Product([
        'is_active' => true,
        'default_cost' => 0,
        'reorder_level' => 0,
        'pieces_per_carton' => 1,
        'base_qty_per_piece' => 1,
    ]);
@endphp

<div class="form-page-shell">
    <div class="space-y-2.5">
        <section class="form-section">
            <div class="form-section-head">
                <span class="form-section-icon"><x-icon name="package" :size="13" /></span>
                <h2 class="form-section-title">{{ __('Basic details') }}</h2>
            </div>

            <div class="form-grid form-grid-2">
                <x-form.input
                    name="name"
                    :label="__('Product Name')"
                    :value="old('name', $product->name)"
                    required
                    :placeholder="__('e.g. Miniket Rice')"
                    autocomplete="off"
                />

                <x-form.input
                    name="sku"
                    :label="__('Product Code / SKU')"
                    :value="old('sku', $product->sku)"
                    required
                    :placeholder="__('e.g. PRD-RICE-001')"
                    class="uppercase tracking-wide"
                    autocomplete="off"
                />
            </div>
        </section>

        <section class="form-section">
            <div class="form-section-head">
                <span class="form-section-icon"><x-icon name="layers" :size="13" /></span>
                <h2 class="form-section-title">{{ __('Classification') }}</h2>
            </div>

            <div class="form-grid form-grid-3">
                <div>
                    <div class="field-label-row">
                        <label for="product_category_id" class="ui-label mb-0">
                            {{ __('Category') }} <span class="text-red-500">*</span>
                        </label>
                        <button
                            type="button"
                            class="field-add-btn"
                            data-modal-open="quick-category-modal"
                            title="{{ __('Add category') }}"
                        >
                            <x-icon name="plus" :size="13" />
                        </button>
                    </div>
                    <select
                        id="product_category_id"
                        name="product_category_id"
                        class="ui-input {{ $errors->has('product_category_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20' : '' }}"
                        required
                        data-category-select
                    >
                        <option value="">{{ __('Select category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('product_category_id', $product->product_category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_category_id')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="field-label-row">
                        <label for="product_brand_id" class="ui-label mb-0">{{ __('Brand') }}</label>
                        <button
                            type="button"
                            class="field-add-btn"
                            data-modal-open="quick-brand-modal"
                            title="{{ __('Add brand') }}"
                        >
                            <x-icon name="plus" :size="13" />
                        </button>
                    </div>
                    <select
                        id="product_brand_id"
                        name="product_brand_id"
                        class="ui-input {{ $errors->has('product_brand_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20' : '' }}"
                        data-brand-select
                    >
                        <option value="">{{ __('No brand') }}</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((string) old('product_brand_id', $product->product_brand_id) === (string) $brand->id)>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_brand_id')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="field-label-row">
                        <label for="product_unit_id" class="ui-label mb-0">
                            {{ __('Base unit') }} <span class="text-red-500">*</span>
                        </label>
                        <button
                            type="button"
                            class="field-add-btn"
                            data-modal-open="quick-unit-modal"
                            title="{{ __('Add unit') }}"
                        >
                            <x-icon name="plus" :size="13" />
                        </button>
                    </div>
                    <select
                        id="product_unit_id"
                        name="product_unit_id"
                        class="ui-input {{ $errors->has('product_unit_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20' : '' }}"
                        required
                        data-unit-select
                        data-pack-unit-select
                    >
                        <option value="">{{ __('Select unit') }}</option>
                        @foreach ($units as $unit)
                            <option
                                value="{{ $unit->id }}"
                                data-abbr="{{ $unit->abbreviation }}"
                                @selected((string) old('product_unit_id', $product->product_unit_id) === (string) $unit->id)
                            >
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                            </option>
                        @endforeach
                    </select>
                    @error('product_unit_id')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-[11px] font-medium text-ink-muted">
                        {{ __('Need a new unit?') }}
                        <button type="button" class="font-bold text-brand-700 underline" data-modal-open="quick-unit-modal">{{ __('Add here') }}</button>
                        ·
                        <a href="{{ route('product-units.index') }}" class="font-bold text-brand-700 underline">{{ __('Manage all units') }}</a>
                    </p>
                </div>

                <x-form.select name="is_active" :label="__('Status')" required>
                    <option value="1" @selected((string) old('is_active', $product->is_active ? '1' : '0') === '1')>{{ __('Active') }}</option>
                    <option value="0" @selected((string) old('is_active', $product->is_active ? '1' : '0') === '0')>{{ __('Inactive') }}</option>
                </x-form.select>
            </div>
        </section>

        <section class="form-section" data-pack-section>
            <div class="form-section-head">
                <span class="form-section-icon"><x-icon name="boxes" :size="13" /></span>
                <h2 class="form-section-title">{{ __('Pack conversion') }}</h2>
            </div>
            <p class="mb-3 text-[12px] font-medium text-ink-muted">
                {{ __('Stock is always counted in the base unit you create above (kg, L, bag, etc.). Carton/piece only convert into that unit when selling or receiving.') }}
            </p>
            <div class="form-grid form-grid-2">
                <x-form.input
                    name="pieces_per_carton"
                    type="number"
                    :label="__('Pieces per carton')"
                    :value="old('pieces_per_carton', $product->pieces_per_carton ?: 1)"
                    min="1"
                    step="1"
                    required
                    data-pack-pieces
                />
                <x-form.input
                    name="base_qty_per_piece"
                    type="number"
                    :label="__('Base qty per piece')"
                    :value="old('base_qty_per_piece', $product->base_qty_per_piece ?: 1)"
                    min="0.001"
                    step="0.001"
                    required
                    data-pack-base-qty
                />
            </div>
            <p
                class="mt-2 text-[12px] font-semibold text-brand-700"
                data-pack-helper
                data-template="{{ __('1 ctn = :pieces × :per_piece :unit = :total :unit') }}"
            >
                {{ __('1 ctn = :pieces × :per_piece :unit = :total :unit', [
                    'pieces' => old('pieces_per_carton', $product->pieces_per_carton ?: 1),
                    'per_piece' => number_format((float) old('base_qty_per_piece', $product->base_qty_per_piece ?: 1), 3),
                    'unit' => $product->unit?->abbreviation ?: __('unit'),
                    'total' => number_format((float) old('pieces_per_carton', $product->pieces_per_carton ?: 1) * (float) old('base_qty_per_piece', $product->base_qty_per_piece ?: 1), 3),
                ]) }}
            </p>
            <p class="mt-1 text-[11px] font-medium text-ink-muted">
                {{ __('Example: oil 1kg × 6 pcs/ctn, or 5kg bottle × 4 pcs/ctn. Use a separate product for each brand/pack.') }}
            </p>
        </section>

        <section class="form-section">
            <div class="form-section-head">
                <span class="form-section-icon"><x-icon name="circle-dollar-sign" :size="13" /></span>
                <h2 class="form-section-title">{{ __('Cost & alerts') }}</h2>
            </div>

            <div class="form-grid form-grid-2">
                <x-form.input
                    name="default_cost"
                    type="number"
                    :label="__('Default Cost')"
                    :value="old('default_cost', $product->default_cost)"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    inputmode="decimal"
                />

                <x-form.input
                    name="reorder_level"
                    type="number"
                    :label="__('Reorder Level')"
                    :value="old('reorder_level', $product->reorder_level)"
                    step="0.001"
                    min="0"
                    placeholder="0"
                    inputmode="decimal"
                />
            </div>
        </section>

        <section class="form-section">
            <div class="form-section-head">
                <span class="form-section-icon"><x-icon name="align-left" :size="13" /></span>
                <h2 class="form-section-title">{{ __('Description') }}</h2>
            </div>

            <x-form.textarea
                name="description"
                :value="old('description', $product->description)"
                rows="2"
                :placeholder="__('Optional product details')"
            />
        </section>
    </div>

    <aside class="space-y-2.5">
        <section class="form-section">
            <div class="form-section-head">
                <span class="form-section-icon"><x-icon name="image" :size="13" /></span>
                <h2 class="form-section-title">{{ __('Product Image') }}</h2>
            </div>

            <label class="file-drop" for="image">
                <span class="file-drop-icon"><x-icon name="upload" :size="14" /></span>
                <span>
                    <p class="file-drop-title">{{ __('Click to upload image') }}</p>
                    <p class="file-drop-sub">{{ __('Max recommended size: 2 MB') }}</p>
                </span>
                <input
                    id="image"
                    type="file"
                    name="image"
                    accept="image/*"
                >
            </label>
            @error('image')
                <p class="text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror

            @if ($product->image_path)
                <div class="flex items-center gap-2.5 rounded-lg border border-[#e4ebe6] bg-white p-2">
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-11 rounded-md object-cover ring-1 ring-[#d5e0d8]">
                    <div class="min-w-0">
                        <p class="text-[12px] font-bold text-ink">{{ __('Current image') }}</p>
                        <label class="mt-1 inline-flex items-center gap-1.5 text-[11px] font-medium text-ink-muted">
                            <input type="checkbox" name="remove_image" value="1" class="size-3.5 rounded border-[#d5e0d8] accent-[#00471b]">
                            {{ __('Remove current image') }}
                        </label>
                    </div>
                </div>
            @endif
        </section>

        <div class="form-note">
            <x-icon name="info" :size="13" class="mt-0.5 shrink-0" />
            <span>{{ __('Products are defined centrally. Creating or editing a product does not change stock balances at any location.') }}</span>
        </div>
    </aside>
</div>
