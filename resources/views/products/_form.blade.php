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
    $selectedUnitId = old('product_unit_id', $product->product_unit_id);
    $selectedUnit = $selectedUnitId ? $units->firstWhere('id', (int) $selectedUnitId) : null;
    $packUnitValue = ($selectedUnit ?? $product->unit)?->abbreviation ?: 'kg';
    if (\App\Support\QuantityMeasure::family($packUnitValue) === 'l') {
        $packUnitValue = 'L';
    }
    $packTotalValue = number_format(max(1, $packPiecesValue) * max(0.001, $packPerPieceValue), 3);
    $isCartonPack = strcasecmp((string) $packNameValue, 'Carton') === 0
        || in_array(mb_strtolower((string) $packNameValue), ['কার্টন', 'ctn'], true);
    // packets = rice/dal; bottles = oil; pieces = soap/shop; whole = total only.
    $defaultCartonPacking = match (true) {
        \App\Support\QuantityMeasure::family($packUnitValue) === 'l' => 'bottles',
        \App\Support\QuantityMeasure::isCountUnit($packUnitValue) => 'pieces',
        default => 'packets',
    };
    if ($isCartonPack && $packPiecesValue > 1 && in_array($pieceNameValue, ['Bottle', __('Bottle')], true)) {
        $defaultCartonPacking = 'bottles';
    } elseif ($isCartonPack && $packPiecesValue > 1 && in_array($pieceNameValue, ['Piece', __('Piece'), 'Soap'], true)) {
        $defaultCartonPacking = 'pieces';
    } elseif ($isCartonPack && $packPiecesValue > 1 && in_array($pieceNameValue, ['Packet', __('Packet')], true)) {
        $defaultCartonPacking = 'packets';
    } elseif ($isCartonPack && $packPiecesValue <= 1 && blank($product->piece_name)) {
        $defaultCartonPacking = 'whole';
    }
    $cartonPacking = old('carton_packing', $defaultCartonPacking);
    if (! in_array($cartonPacking, ['whole', 'packets', 'bottles', 'pieces'], true)) {
        $cartonPacking = $cartonPacking === 'inner' ? 'packets' : 'whole';
    }
    $isCartonMode = $isCartonPack && in_array($cartonPacking, ['packets', 'bottles', 'pieces'], true);
    $unitIsCount = \App\Support\QuantityMeasure::isCountUnit($packUnitValue);
    $isPiecePack = in_array($packNameValue, ['Piece', __('Piece')], true)
        || in_array(mb_strtolower((string) $packNameValue), ['piece', 'pc', 'pcs', 'pis', 'পিস'], true);
    // Soap and other counted items: pack type Piece means 1 sell unit = 1 stock unit.
    // Hide the tautology "1 piece = piece" even before base unit is chosen.
    $isSimplePieceCount = ! $isCartonMode && $isPiecePack;
    $isPieceCartonCount = $isCartonMode && $cartonPacking === 'pieces';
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
        class="form-section pack-size-section"
        data-pack-section
        data-simple-template="{{ __('1 :pack = :total :unit') }}"
        data-multi-template="{{ __('1 :pack = :count :inner × :qty :unit = :total :unit') }}"
        data-label-simple-qty="{{ __('1 :pack = :unit', ['pack' => ':pack', 'unit' => ':unit']) }}"
        data-label-carton-count="{{ __(':inner / carton', ['inner' => ':inner']) }}"
        data-label-carton-qty="{{ __('1 :inner = :unit', ['inner' => ':inner', 'unit' => ':unit']) }}"
        data-label-packets-count="{{ __('Packets / carton') }}"
        data-label-packets-qty="{{ __('1 packet = kg') }}"
        data-label-bottles-count="{{ __('Bottles / carton') }}"
        data-label-bottles-qty="{{ __('1 bottle = L') }}"
        data-label-pieces-count="{{ __('Pieces / carton') }}"
        data-label-pieces-qty="{{ __('1 :inner = :unit', ['inner' => ':inner', 'unit' => ':unit']) }}"
        data-count-template="{{ __('1 :pack = :count :inner') }}"
        data-piece-count-template="{{ __('1 :pack') }}"
        data-note-packets-count=""
        data-note-packets-qty=""
        data-note-bottles-count=""
        data-note-bottles-qty=""
        data-note-pieces-count="{{ __('Each piece counts as 1. Enter how many pieces are in the carton.') }}"
        data-note-pieces-qty=""
        data-note-simple-piece="{{ __('Each item is 1 piece. No size to enter.') }}"
        data-preview-sub="{{ __('Stock is always stored in the base unit selected above.') }}"
        data-fallback-unit="kg"
    >
        <div class="pack-size-hero">
            <div class="pack-size-hero-copy">
                <p class="pack-size-kicker">{{ __('Pack size') }}</p>
                <h2 class="pack-size-title">{{ __('Pack size (main)') }}</h2>
                <p class="pack-size-lead">{{ __('One tap sets chalan, stock and sale the same way.') }}</p>
            </div>
            <div class="pack-preview pack-preview-live" aria-live="polite">
                <p class="pack-preview-label">{{ __('This product pack means') }}</p>
                <p class="pack-preview-value" data-pack-helper>
                    @if ($isPieceCartonCount)
                        {{ __('1 :pack = :count :inner', [
                            'pack' => $packOptions[$packNameValue] ?? $packNameValue,
                            'count' => max($packPiecesValue, 1),
                            'inner' => $packOptions['Piece'] ?? __('Piece'),
                        ]) }}
                    @elseif ($isCartonMode)
                        {{ __('1 :pack = :count :inner × :qty :unit = :total :unit', [
                            'pack' => $packOptions[$packNameValue] ?? $packNameValue,
                            'count' => $packPiecesValue,
                            'inner' => $pieceNameValue,
                            'qty' => \App\Support\QuantityMeasure::formatPlain($packPerPieceValue),
                            'unit' => $packUnitValue,
                            'total' => \App\Support\QuantityMeasure::formatPlain(max(1, $packPiecesValue) * max(0.001, $packPerPieceValue)),
                        ]) }}
                    @elseif ($isSimplePieceCount)
                        {{ __('1 :pack', ['pack' => $packOptions[$packNameValue] ?? $packNameValue]) }}
                    @else
                        {{ __('1 :pack = :total :unit', [
                            'pack' => $packOptions[$packNameValue] ?? $packNameValue,
                            'total' => \App\Support\QuantityMeasure::formatPlain(max(1, $packPiecesValue) * max(0.001, $packPerPieceValue)),
                            'unit' => $packUnitValue,
                        ]) }}
                    @endif
                </p>
                <p class="pack-preview-sub" data-pack-preview-sub>
                    @if ($isSimplePieceCount)
                        {{ __('Each item is 1 piece. No size to enter.') }}
                    @else
                        {{ __('Stock is always stored in the base unit selected above.') }}
                    @endif
                </p>
            </div>
        </div>

        <div class="pack-controls-row" data-pack-presets>
            <div class="pack-control">
                <label for="pack_preset_select" class="ui-label">{{ __('Quick pick') }}</label>
                <select id="pack_preset_select" class="ui-input pack-preset-select" data-pack-preset-select>
                    <option value="">{{ __('Common packs…') }}</option>
                    <optgroup label="{{ __('Food') }}">
                        <option value="bosta-50" data-mode="simple" data-pack="Bosta" data-inner="Packet" data-pieces="1" data-qty="50" data-unit="kg">
                            {{ __('Bosta') }}
                        </option>
                        <option value="carton-20x1" data-mode="carton" data-pack="Carton" data-inner="Packet" data-pieces="20" data-qty="1" data-unit="kg" data-carton-packing="packets">
                            {{ __('Packet carton') }}
                        </option>
                        <option value="carton-20" data-mode="simple" data-pack="Carton" data-inner="Packet" data-pieces="1" data-qty="20" data-unit="kg" data-carton-packing="whole">
                            {{ __('Carton') }}
                        </option>
                        <option value="packet-1" data-mode="simple" data-pack="Packet" data-inner="Packet" data-pieces="1" data-qty="1" data-unit="kg">
                            {{ __('Packet') }}
                        </option>
                    </optgroup>
                    <optgroup label="{{ __('Oil') }}">
                        <option value="oil-12x1" data-mode="carton" data-pack="Carton" data-inner="Bottle" data-pieces="12" data-qty="1" data-unit="L" data-carton-packing="bottles">
                            {{ __('Bottle carton') }}
                        </option>
                        <option value="oil-5" data-mode="simple" data-pack="Bottle" data-inner="Bottle" data-pieces="1" data-qty="5" data-unit="L">
                            {{ __('Bottle') }}
                        </option>
                    </optgroup>
                    <optgroup label="{{ __('Shop') }}">
                        <option value="soap-24" data-mode="carton" data-pack="Carton" data-inner="Piece" data-pieces="24" data-qty="1" data-unit="pc" data-carton-packing="pieces">
                            {{ __('Piece carton') }}
                        </option>
                        <option value="piece-1" data-mode="simple" data-pack="Piece" data-inner="Piece" data-pieces="1" data-qty="1" data-unit="pc">
                            {{ __('Piece') }}
                        </option>
                        <option value="packet-half" data-mode="simple" data-pack="Packet" data-inner="Packet" data-pieces="1" data-qty="0.5" data-unit="kg">
                            {{ __('Spice packet') }}
                        </option>
                    </optgroup>
                </select>
            </div>

            <div class="pack-control">
                <label for="pack_name" class="ui-label">{{ __('Pack type') }}</label>
                <select id="pack_name" name="pack_name" class="ui-input pack-preset-select" required data-pack-name>
                    @foreach ($packOptions as $value => $label)
                        <option value="{{ $value }}" @selected($packNameValue === $value || $packNameValue === $label)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('pack_name')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pack-control {{ $isCartonPack ? '' : 'hidden' }}" data-carton-packing-wrap>
                <label for="carton_packing_select" class="ui-label">{{ __('Inside') }}</label>
                <input type="hidden" id="carton_packing" value="{{ $cartonPacking }}" data-carton-packing>
                <select
                    id="carton_packing_select"
                    class="ui-input pack-preset-select"
                    data-carton-packing-select
                >
                    <option value="packets" @selected($cartonPacking === 'packets')>{{ __('Packets') }}</option>
                    <option value="bottles" @selected($cartonPacking === 'bottles')>{{ __('Bottles') }}</option>
                    <option value="pieces" @selected($cartonPacking === 'pieces')>{{ __('Pieces') }}</option>
                    <option value="whole" @selected($cartonPacking === 'whole')>{{ __('Whole') }}</option>
                </select>
            </div>

            <div class="pack-control pack-control-size" data-pack-size-slot @class(['hidden' => $isSimplePieceCount])>
                <div data-carton-only class="hidden">
                    @php
                        $resolvedPiece = match ($cartonPacking) {
                            'bottles' => 'Bottle',
                            'pieces' => 'Piece',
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

                <div class="pack-size-fields" data-carton-fields @class(['hidden' => ! $isCartonMode, 'is-single' => $isPieceCartonCount])>
                    <div>
                        <label for="pieces_per_carton" class="ui-label" data-carton-count-label>
                            @if ($cartonPacking === 'bottles')
                                {{ __('Bottles / carton') }}
                            @elseif ($cartonPacking === 'pieces')
                                {{ __('Pieces / carton') }}
                            @else
                                {{ __('Packets / carton') }}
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
                        <p class="field-note hidden" data-carton-count-note></p>
                        @error('pieces_per_carton')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div data-carton-qty-wrap @class(['hidden' => $isPieceCartonCount])>
                        <label for="base_qty_per_piece_carton" class="ui-label" data-carton-qty-label>
                            @if ($cartonPacking === 'bottles')
                                {{ __('1 bottle =') }} L
                            @elseif ($cartonPacking === 'pieces')
                                {{ __('1 :inner = :unit', ['inner' => __('Piece'), 'unit' => $packUnitValue]) }}
                            @else
                                {{ __('1 packet =') }} {{ $packUnitValue }}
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
                        <p class="field-note hidden" data-carton-qty-note></p>
                    </div>
                </div>

                <div data-simple-fields @class(['hidden' => $isCartonMode || $isSimplePieceCount])>
                    <div data-simple-qty-wrap>
                        <label for="base_qty_per_piece_simple" class="ui-label" data-simple-qty-label>
                            @unless ($isSimplePieceCount)
                                {{ __('1 :pack = :unit', ['pack' => $packOptions[$packNameValue] ?? $packNameValue, 'unit' => $packUnitValue]) }}
                                <span class="text-red-500">*</span>
                            @endunless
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
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" name="pieces_per_carton" value="1" data-pack-pieces-hidden @disabled($isCartonMode)>
        <input type="hidden" name="base_qty_per_piece" value="{{ old('base_qty_per_piece', $product->base_qty_per_piece ?: 1) }}" data-pack-base-qty-hidden>
        <input type="hidden" name="piece_name" value="{{ $isCartonMode ? $pieceNameValue : '' }}" data-piece-name-hidden @disabled($isCartonMode)>
    </section>

    @php
        $sellUnitLabel = $isCartonMode
            ? match ($cartonPacking) {
                'bottles' => __('Bottle'),
                'pieces' => __('Piece'),
                default => __('Packet'),
            }
            : ($packOptions[$packNameValue] ?? $packNameValue);
        $isPieceSell = $isCartonMode
            ? $cartonPacking === 'pieces'
            : in_array($packNameValue, ['Piece', __('Piece')], true);
        $unitAbbrLower = mb_strtolower((string) $packUnitValue);
        $isWeightOrVolumeUnit = in_array($unitAbbrLower, ['kg', 'l', 'lt', 'ltr', 'liter', 'litre'], true)
            || in_array($packUnitValue, ['কেজি', 'লিটার', 'লিঃ'], true);
        // Piece/count sell ≠ loose kg — never show them as peer prices.
        $allowsLoosePrice = $isWeightOrVolumeUnit && ! $isPieceSell;
        $sellPriceNote = match (true) {
            $isCartonMode && $cartonPacking === 'bottles' => __('Main sell price for oil — used when selling by bottle.'),
            $isCartonMode && $cartonPacking === 'pieces', $isPieceSell => __('Main sell price for shop pieces.'),
            $isCartonMode => __('Main sell price for rice/sugar packets.'),
            in_array($packNameValue, ['Bottle', __('Bottle')], true) => __('Main sell price for oil — used when selling by bottle.'),
            in_array($packNameValue, ['Packet', __('Packet')], true) => __('Main sell price for rice/sugar packets.'),
            default => __('Main sell price for whole bosta/packet/bottle.'),
        };
    @endphp
    <section
        class="form-section price-size-section"
        data-price-section
        data-label-base-price="{{ __('Loose price per :unit', ['unit' => ':unit']) }}"
        data-label-sell-price="{{ __('Price per 1 :pack', ['pack' => ':pack']) }}"
        data-note-base-price="{{ __('Optional — only if you also sell loose by kg/L.') }}"
        data-note-sell-bottle="{{ __('Main sell price for oil — used when selling by bottle.') }}"
        data-note-sell-packet="{{ __('Main sell price for rice/sugar packets.') }}"
        data-note-sell-piece="{{ __('Main sell price for shop pieces.') }}"
        data-note-sell-pack="{{ __('Main sell price for whole bosta/packet/bottle.') }}"
        data-sub-with-loose="{{ __('Main price = how you usually sell. Loose kg/L price is optional.') }}"
        data-sub-pack-only="{{ __('Enter the sell price for one pack/piece. No separate kg price for piece items.') }}"
    >
        <div class="pack-size-step-head">
            <span class="form-section-icon"><x-icon name="badge-dollar-sign" :size="13" /></span>
            <div>
                <h2 class="form-section-title">{{ __('Selling price') }}</h2>
                <p class="pack-size-step-sub" data-price-section-sub>
                    {{ $allowsLoosePrice
                        ? __('Main price = how you usually sell. Loose kg/L price is optional.')
                        : __('Enter the sell price for one pack/piece. No separate kg price for piece items.') }}
                </p>
            </div>
        </div>

        <div class="price-card-grid {{ $allowsLoosePrice ? '' : 'is-single' }}" data-price-card-grid>
            <div class="price-card is-main">
                <p class="price-card-badge">{{ __('Main') }}</p>
                <x-form.input
                    name="default_pack_selling_price"
                    type="number"
                    :label="__('Price per 1 :pack', ['pack' => $sellUnitLabel])"
                    :value="old('default_pack_selling_price', (float) ($product->default_pack_selling_price ?? 0) > 0 ? $product->default_pack_selling_price : '')"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    inputmode="decimal"
                    required
                    data-pack-selling-price
                />
                <p class="field-note" data-sell-price-note>{{ $sellPriceNote }}</p>
            </div>
            <div class="price-card is-optional {{ $allowsLoosePrice ? '' : 'hidden' }}" data-loose-price-card @if (! $allowsLoosePrice) hidden @endif>
                <p class="price-card-badge">{{ __('Optional') }}</p>
                <x-form.input
                    name="default_selling_price"
                    type="number"
                    :label="__('Loose price per :unit', ['unit' => $packUnitValue])"
                    :value="old('default_selling_price', (float) ($product->default_selling_price ?? 0) > 0 ? $product->default_selling_price : '')"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    inputmode="decimal"
                    data-base-selling-price
                />
                <p class="field-note" data-base-price-note>{{ __('Optional — only if you also sell loose by kg/L.') }}</p>
            </div>
        </div>
        <p class="price-live-preview" data-price-preview></p>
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
