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
        'default_selling_price' => 0,
        'reorder_level' => 0,
        'pack_name' => 'Bosta',
        'piece_name' => 'Bottle',
        'pieces_per_carton' => 1,
        'base_qty_per_piece' => 1,
    ]);

    $packNameValue = old('pack_name', $product->pack_name ?: 'Bosta');
    $pieceNameValue = old('piece_name', $product->piece_name ?: 'Packet');
    $packPiecesValue = (int) old('pieces_per_carton', $product->pieces_per_carton ?: 1);
    $packPerPieceValue = (float) old('base_qty_per_piece', $product->base_qty_per_piece ?: 1);
    $packUnitValue = $product->unit?->abbreviation ?: 'kg';
    $packTotalValue = number_format(max(1, $packPiecesValue) * max(0.001, $packPerPieceValue), 3);
    $isCartonPack = strcasecmp((string) $packNameValue, 'Carton') === 0
        || in_array(mb_strtolower((string) $packNameValue), ['কার্টন', 'ctn'], true);
    // packets = rice packets inside; bottles = oil bottles inside; whole = total kg/L only.
    $defaultCartonPacking = 'packets';
    if ($isCartonPack && $packPiecesValue > 1 && in_array($pieceNameValue, ['Bottle', __('Bottle')], true)) {
        $defaultCartonPacking = 'bottles';
    } elseif ($isCartonPack && $packPiecesValue <= 1 && blank($product->piece_name)) {
        $defaultCartonPacking = 'whole';
    }
    $cartonPacking = old('carton_packing', $defaultCartonPacking);
    if (! in_array($cartonPacking, ['whole', 'packets', 'bottles'], true)) {
        $cartonPacking = $cartonPacking === 'inner' ? 'packets' : 'whole';
    }
    $isCartonMode = $isCartonPack && in_array($cartonPacking, ['packets', 'bottles'], true);
    $packOptions = [
        'Bosta' => __('Bosta'),
        'Packet' => __('Packet'),
        'Bottle' => __('Bottle'),
        'Carton' => __('Carton'),
        'Piece' => __('Piece'),
    ];
@endphp

<div class="product-form">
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

        <div class="form-grid form-grid-2">
            <div>
                <div class="field-label-row">
                    <label for="product_category_id" class="ui-label mb-0">
                        {{ __('Category') }} <span class="text-red-500">*</span>
                    </label>
                    <button type="button" class="field-add-btn" data-modal-open="quick-category-modal" title="{{ __('Add category') }}">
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
                    <button type="button" class="field-add-btn" data-modal-open="quick-brand-modal" title="{{ __('Add brand') }}">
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
                    <button type="button" class="field-add-btn" data-modal-open="quick-unit-modal" title="{{ __('Add unit') }}">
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
            </div>

            <x-form.select name="is_active" :label="__('Status')" required>
                <option value="1" @selected((string) old('is_active', $product->is_active ? '1' : '0') === '1')>{{ __('Active') }}</option>
                <option value="0" @selected((string) old('is_active', $product->is_active ? '1' : '0') === '0')>{{ __('Inactive') }}</option>
            </x-form.select>
        </div>
    </section>

    <section
        class="form-section"
        data-pack-section
        data-simple-template="{{ __('1 :pack = :total :unit') }}"
        data-multi-template="{{ __('1 :pack = :count :inner × :qty :unit = :total :unit') }}"
        data-label-simple-qty="{{ __('How many :unit in 1 :pack') }}"
        data-label-carton-count="{{ __(':inner in 1 carton') }}"
        data-label-carton-qty="{{ __('How many :unit in each :inner') }}"
        data-label-packets-count="{{ __('How many packets in 1 carton') }}"
        data-label-packets-qty="{{ __('How many kg in each packet') }}"
        data-label-bottles-count="{{ __('How many bottles in 1 carton') }}"
        data-label-bottles-qty="{{ __('How many liters in each bottle') }}"
        data-note-packets-count="{{ __('Example: 20 rice packets in one carton.') }}"
        data-note-packets-qty="{{ __('Example: each packet is 1 kg.') }}"
        data-note-bottles-count="{{ __('Example: 12 oil bottles in one carton.') }}"
        data-note-bottles-qty="{{ __('Example: each bottle is 1 liter.') }}"
        data-fallback-unit="kg"
    >
        <div class="form-section-head">
            <span class="form-section-icon"><x-icon name="boxes" :size="13" /></span>
            <h2 class="form-section-title">{{ __('Pack size (main)') }}</h2>
        </div>
        <p class="form-section-hint">
            {{ __('This is how the product arrives on the truck. Receiving will count carton/bosta first, then convert into stock kg/L.') }}
        </p>

        <div class="pack-presets" data-pack-presets>
            <button type="button" class="pack-preset" data-pack-preset data-mode="simple" data-pack="Bosta" data-inner="Packet" data-pieces="1" data-qty="50" data-unit="kg">
                {{ __('Rice bosta 50kg') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="simple" data-pack="Carton" data-inner="Packet" data-pieces="1" data-qty="20" data-unit="kg" data-carton-packing="whole">
                {{ __('Rice carton 20kg') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="carton" data-pack="Carton" data-inner="Packet" data-pieces="20" data-qty="1" data-unit="kg" data-carton-packing="packets">
                {{ __('Rice carton 20×1kg packets') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="simple" data-pack="Packet" data-inner="Packet" data-pieces="1" data-qty="1" data-unit="kg">
                {{ __('Dal/sugar packet 1kg') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="simple" data-pack="Bottle" data-inner="Bottle" data-pieces="1" data-qty="5" data-unit="L">
                {{ __('Oil bottle 5L') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="carton" data-pack="Carton" data-inner="Bottle" data-pieces="12" data-qty="1" data-unit="L" data-carton-packing="bottles">
                {{ __('Oil carton 12×1L') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="simple" data-pack="Piece" data-inner="Piece" data-pieces="1" data-qty="1" data-unit="pc">
                {{ __('Soap piece') }}
            </button>
            <button type="button" class="pack-preset" data-pack-preset data-mode="simple" data-pack="Packet" data-inner="Packet" data-pieces="1" data-qty="0.5" data-unit="kg">
                {{ __('Tea/spice packet') }}
            </button>
        </div>

        <div class="form-grid form-grid-2">
            <div>
                <label for="pack_name" class="ui-label">{{ __('Pack type') }} <span class="text-red-500">*</span></label>
                <select id="pack_name" name="pack_name" class="ui-input" required data-pack-name>
                    @foreach ($packOptions as $value => $label)
                        <option value="{{ $value }}" @selected($packNameValue === $value || $packNameValue === $label)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('pack_name')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div data-carton-packing-wrap @class(['hidden' => ! $isCartonPack])>
                <label for="carton_packing" class="ui-label">{{ __('How is the carton packed?') }}</label>
                <select id="carton_packing" class="ui-input" data-carton-packing>
                    <option value="packets" @selected($cartonPacking === 'packets')>{{ __('Packets inside (like rice packets)') }}</option>
                    <option value="bottles" @selected($cartonPacking === 'bottles')>{{ __('Bottles inside (like oil bottles)') }}</option>
                    <option value="whole" @selected($cartonPacking === 'whole')>{{ __('Whole carton — enter total kg/L') }}</option>
                </select>
                <p class="field-note">{{ __('Rice carton: packets then kg. Oil carton: bottles then liters.') }}</p>
            </div>
        </div>

        <div data-carton-only class="hidden">
            @php
                $resolvedPiece = match ($cartonPacking) {
                    'bottles' => 'Bottle',
                    'packets' => 'Packet',
                    default => in_array($pieceNameValue, ['Bottle', 'Packet', 'Piece'], true) ? $pieceNameValue : 'Packet',
                };
            @endphp
            <select id="piece_name" name="piece_name" class="ui-input" data-piece-name aria-hidden="true" tabindex="-1">
                <option value="Packet" @selected($resolvedPiece === 'Packet')>{{ __('Packet') }}</option>
                <option value="Bottle" @selected($resolvedPiece === 'Bottle')>{{ __('Bottle') }}</option>
                <option value="Piece" @selected($resolvedPiece === 'Piece')>{{ __('Piece') }}</option>
            </select>
        </div>

        <div class="form-grid form-grid-2" data-carton-fields @class(['hidden' => ! $isCartonMode])>
            <div>
                <label for="pieces_per_carton" class="ui-label" data-carton-count-label>
                    @if ($cartonPacking === 'bottles')
                        {{ __('How many bottles in 1 carton') }}
                    @else
                        {{ __('How many packets in 1 carton') }}
                    @endif
                    <span class="text-red-500">*</span>
                </label>
                <input
                    id="pieces_per_carton"
                    type="number"
                    name="pieces_per_carton"
                    class="ui-input"
                    min="1"
                    step="1"
                    value="{{ $isCartonMode ? max($packPiecesValue, 2) : 1 }}"
                    data-pack-pieces
                    @if (! $isCartonMode) disabled @endif
                >
                <p class="field-note" data-carton-count-note>
                    {{ $cartonPacking === 'bottles' ? __('Example: 12 oil bottles in one carton.') : __('Example: 20 rice packets in one carton.') }}
                </p>
                @error('pieces_per_carton')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="base_qty_per_piece_carton" class="ui-label" data-carton-qty-label>
                    @if ($cartonPacking === 'bottles')
                        {{ __('How many liters in each bottle') }}
                    @else
                        {{ __('How many kg in each packet') }}
                    @endif
                    <span class="text-red-500">*</span>
                </label>
                <input
                    id="base_qty_per_piece_carton"
                    type="number"
                    class="ui-input"
                    min="0.001"
                    step="0.001"
                    inputmode="decimal"
                    value="{{ old('base_qty_per_piece', $product->base_qty_per_piece ?: 1) }}"
                    data-pack-base-qty-carton
                >
                <p class="field-note" data-carton-qty-note>
                    {{ $cartonPacking === 'bottles' ? __('Example: each bottle is 1 liter.') : __('Example: each packet is 1 kg.') }}
                </p>
            </div>
        </div>

        <div class="form-grid form-grid-2" data-simple-fields @class(['hidden' => $isCartonMode])>
            <div>
                <label for="base_qty_per_piece_simple" class="ui-label" data-simple-qty-label>
                    {{ __('How many :unit in 1 :pack', ['unit' => $packUnitValue, 'pack' => $packOptions[$packNameValue] ?? $packNameValue]) }}
                    <span class="text-red-500">*</span>
                </label>
                <input
                    id="base_qty_per_piece_simple"
                    type="number"
                    class="ui-input"
                    min="0.001"
                    step="0.001"
                    inputmode="decimal"
                    value="{{ old('base_qty_per_piece', $product->base_qty_per_piece ?: 1) }}"
                    data-pack-base-qty-simple
                >
                <p class="field-note">{{ __('Example: 1 carton = 20 kg rice, 50 kg bosta, 1 kg packet.') }}</p>
            </div>
        </div>

        <input type="hidden" name="pieces_per_carton" value="1" data-pack-pieces-hidden @disabled($isCartonMode)>
        <input type="hidden" name="base_qty_per_piece" value="{{ old('base_qty_per_piece', $product->base_qty_per_piece ?: 1) }}" data-pack-base-qty-hidden>
        <input type="hidden" name="piece_name" value="{{ $isCartonMode ? $pieceNameValue : '' }}" data-piece-name-hidden @disabled($isCartonMode)>

        <div class="pack-preview">
            <p class="pack-preview-label">{{ __('This product pack means') }}</p>
            <p class="pack-preview-value" data-pack-helper>
                @if ($isCartonMode)
                    {{ __('1 :pack = :count :inner × :qty :unit = :total :unit', [
                        'pack' => $packOptions[$packNameValue] ?? $packNameValue,
                        'count' => $packPiecesValue,
                        'inner' => $pieceNameValue,
                        'qty' => number_format($packPerPieceValue, 3),
                        'unit' => $packUnitValue,
                        'total' => $packTotalValue,
                    ]) }}
                @else
                    {{ __('1 :pack = :total :unit', [
                        'pack' => $packOptions[$packNameValue] ?? $packNameValue,
                        'total' => $packTotalValue,
                        'unit' => $packUnitValue,
                    ]) }}
                @endif
            </p>
            <p class="pack-preview-sub">{{ __('Stock is always stored in the base unit selected above.') }}</p>
        </div>
    </section>

    @php
        $sellUnitLabel = $isCartonMode
            ? ($cartonPacking === 'bottles' ? __('Bottle') : __('Packet'))
            : ($packOptions[$packNameValue] ?? $packNameValue);
    @endphp
    <section
        class="form-section"
        data-price-section
        data-label-base-price="{{ __('Price per :unit', ['unit' => ':unit']) }}"
        data-label-sell-price="{{ __('Price per 1 :pack', ['pack' => ':pack']) }}"
        data-note-base-price="{{ __('Optional — only if you also sell loose by kg/L.') }}"
        data-note-sell-bottle="{{ __('Main sell price for oil — used when selling by bottle.') }}"
        data-note-sell-packet="{{ __('Main sell price for rice/sugar packets.') }}"
        data-note-sell-pack="{{ __('Main sell price for whole bosta/packet/bottle.') }}"
    >
        <div class="form-section-head">
            <span class="form-section-icon"><x-icon name="badge-dollar-sign" :size="13" /></span>
            <h2 class="form-section-title">{{ __('Selling price') }}</h2>
        </div>
        <p class="form-section-hint">{{ __('Oil sells by bottle. Rice packet sells by packet. Bosta can sell by bosta. Loose kg/L is optional.') }}</p>
        <div class="form-grid form-grid-2">
            <div>
                <x-form.input
                    name="default_pack_selling_price"
                    type="number"
                    :label="__('Price per 1 :pack', ['pack' => $sellUnitLabel])"
                    :value="old('default_pack_selling_price', (float) ($product->default_pack_selling_price ?? 0) > 0 ? $product->default_pack_selling_price : '')"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    inputmode="decimal"
                    data-pack-selling-price
                />
                <p class="field-note" data-sell-price-note>
                    @if ($isCartonMode && $cartonPacking === 'bottles')
                        {{ __('Main sell price for oil — used when selling by bottle.') }}
                    @elseif ($isCartonMode)
                        {{ __('Main sell price for rice/sugar packets.') }}
                    @else
                        {{ __('Main sell price for whole bosta/packet/bottle.') }}
                    @endif
                </p>
            </div>
            <div>
                <x-form.input
                    name="default_selling_price"
                    type="number"
                    :label="__('Price per :unit', ['unit' => $packUnitValue])"
                    :value="old('default_selling_price', (float) ($product->default_selling_price ?? 0) > 0 ? $product->default_selling_price : '')"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    inputmode="decimal"
                    required
                    data-base-selling-price
                />
                <p class="field-note" data-base-price-note>{{ __('Optional — only if you also sell loose by kg/L.') }}</p>
            </div>
        </div>
        <p class="pack-preview-sub mt-2" data-price-preview></p>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <span class="form-section-icon"><x-icon name="bell" :size="13" /></span>
            <h2 class="form-section-title">{{ __('Stock alerts') }}</h2>
        </div>

        <div class="form-grid form-grid-2">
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
            <x-form.select name="tracks_expiry" :label="__('Tracks expiry date')" required>
                <option value="0" @selected(! old('tracks_expiry', $product->tracks_expiry))>{{ __('No') }}</option>
                <option value="1" @selected((bool) old('tracks_expiry', $product->tracks_expiry))>{{ __('Yes — require expiry on receive') }}</option>
            </x-form.select>
        </div>
        <p class="form-section-hint mt-2">{{ __('When enabled, chalan and opening stock must include an expiry date. Managers only see lots for their own location.') }}</p>
    </section>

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
            <input id="image" type="file" name="image" accept="image/*">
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
