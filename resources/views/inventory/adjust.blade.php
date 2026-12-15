<x-layouts.app :title="__('Stock Adjustment')" :subtitle="__('Adjustments and damaged/lost postings create ledger entries')">
    <div class="mx-auto max-w-5xl space-y-6">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Inventory') }}</p>
            <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Stock Adjustment') }}</h1>
            <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Enter pack counts (bosta/carton/bottle) plus optional leftover kg/L — same as chalan and sales.') }}</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('inventory.adjustments.store') }}" class="space-y-6" data-inventory-lines>
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.select name="location_id" :label="__('Location')" :required="true">
                        <option value="">{{ __('Select location') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', request('location_id')) === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="adjustment_date" :label="__('Transaction Date')" type="date" :value="old('adjustment_date', now()->toDateString())" :required="true" />
                    <x-form.select name="mode" :label="__('Movement type')" :required="true">
                        <option value="adjustment" @selected(old('mode', 'adjustment') === 'adjustment')>{{ __('Stock Adjustment') }}</option>
                        <option value="damage" @selected(old('mode') === 'damage')>{{ __('Damaged / Lost') }}</option>
                    </x-form.select>
                    <x-form.input name="reason" :label="__('Reason')" :value="old('reason')" :placeholder="__('Optional reason')" />
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-ink">
                    <input type="checkbox" name="allow_negative" value="1" @checked(old('allow_negative')) class="rounded border-sidebar-border">
                    {{ __('Explicitly authorize negative stock for this posting') }}
                </label>

                @error('items')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <div class="space-y-3" data-lines>
                    @php
                        $oldItems = old('items', [[
                            'product_id' => request('product_id'),
                            'entry_qty' => '',
                            'entry_portion_qty' => '',
                            'quantity' => '',
                            'direction' => 'in',
                            'notes' => '',
                        ]]);
                    @endphp
                    @foreach ($oldItems as $index => $item)
                        @php $selectedProduct = $products->firstWhere('id', $item['product_id'] ?? null); @endphp
                        <div class="grid gap-3 rounded-2xl bg-surface p-3 lg:grid-cols-[1.3fr_0.65fr_0.65fr_0.75fr_0.7fr_1fr_auto]" data-line>
                            <div>
                                <label class="ui-label">{{ __('Product') }}</label>
                                <select name="items[{{ $index }}][product_id]" class="ui-input" data-inventory-product required>
                                    <option value="">{{ __('Select product') }}</option>
                                    @foreach ($products as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            data-unit="{{ $product->unit?->abbreviation }}"
                                            data-pack-name="{{ $product->packName() }}"
                                            data-piece-name="{{ $product->pieceName() }}"
                                            data-pieces-per-carton="{{ $product->pieces_per_carton ?: 1 }}"
                                            data-base-qty-per-piece="{{ $product->base_qty_per_piece ?: 1 }}"
                                            data-pack-summary="{{ $product->packSummary() }}"
                                            @selected((string) ($item['product_id'] ?? '') === (string) $product->id)
                                        >
                                            {{ $product->name }} ({{ $product->packSummary() }})
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[11px] font-medium text-ink-muted" data-inventory-pack-hint>{{ $selectedProduct?->packSummary() ?: ' ' }}</p>
                            </div>
                            <div>
                                <label class="ui-label" data-inventory-pack-label>{{ $selectedProduct?->packName() ?: __('Pack') }}</label>
                                <input type="number" step="1" min="0" inputmode="numeric" name="items[{{ $index }}][entry_qty]" value="{{ $item['entry_qty'] ?? '' }}" class="ui-input" data-inventory-entry-qty placeholder="0">
                                <input type="hidden" name="items[{{ $index }}][entry_unit]" value="ctn">
                            </div>
                            <div>
                                <label class="ui-label" data-inventory-portion-label>{{ __('Portion') }}@if ($selectedProduct?->unit?->abbreviation) ({{ $selectedProduct->unit->abbreviation }})@endif</label>
                                <input type="number" step="0.001" min="0" inputmode="decimal" name="items[{{ $index }}][entry_portion_qty]" value="{{ $item['entry_portion_qty'] ?? '' }}" class="ui-input" data-inventory-portion-qty placeholder="0">
                            </div>
                            <div>
                                <label class="ui-label">{{ __('Stock qty') }}</label>
                                <input type="text" name="items[{{ $index }}][quantity]" value="{{ isset($item['quantity']) && $item['quantity'] !== '' ? \App\Support\QuantityMeasure::formatPlain($item['quantity']) : '' }}" class="ui-input bg-white font-bold" data-inventory-base-qty readonly required>
                                <p class="mt-1 text-[11px] font-medium text-ink-muted" data-inventory-unit-hint>{{ $selectedProduct?->unit?->abbreviation ?: ' ' }}</p>
                            </div>
                            <div>
                                <label class="ui-label">{{ __('Direction') }}</label>
                                <select name="items[{{ $index }}][direction]" class="ui-input">
                                    <option value="in" @selected(($item['direction'] ?? 'in') === 'in')>{{ __('Increase') }}</option>
                                    <option value="out" @selected(($item['direction'] ?? '') === 'out')>{{ __('Decrease') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">{{ __('Line notes') }}</label>
                                <input type="text" name="items[{{ $index }}][notes]" value="{{ $item['notes'] ?? '' }}" class="ui-input">
                            </div>
                            <div class="flex items-end">
                                <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white" data-remove-line><x-icon name="trash-2" :size="16" /></button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-button type="button" variant="secondary" size="sm" data-add-line><x-icon name="plus" :size="14" /> {{ __('Add line') }}</x-button>

                <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes')" rows="3" />

                <div class="flex justify-end gap-3 border-t border-sidebar-border pt-5">
                    <x-button href="{{ route('inventory.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Post to Ledger') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    <template id="inventory-adjust-line-template">
        <div class="grid gap-3 rounded-2xl bg-surface p-3 lg:grid-cols-[1.3fr_0.65fr_0.65fr_0.75fr_0.7fr_1fr_auto]" data-line>
            <div>
                <label class="ui-label">{{ __('Product') }}</label>
                <select name="items[__INDEX__][product_id]" class="ui-input" data-inventory-product required>
                    <option value="">{{ __('Select product') }}</option>
                    @foreach ($products as $product)
                        <option
                            value="{{ $product->id }}"
                            data-unit="{{ $product->unit?->abbreviation }}"
                            data-pack-name="{{ $product->packName() }}"
                            data-piece-name="{{ $product->pieceName() }}"
                            data-pieces-per-carton="{{ $product->pieces_per_carton ?: 1 }}"
                            data-base-qty-per-piece="{{ $product->base_qty_per_piece ?: 1 }}"
                            data-pack-summary="{{ $product->packSummary() }}"
                        >{{ $product->name }} ({{ $product->packSummary() }})</option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] font-medium text-ink-muted" data-inventory-pack-hint> </p>
            </div>
            <div>
                <label class="ui-label" data-inventory-pack-label>{{ __('Pack') }}</label>
                <input type="number" step="1" min="0" inputmode="numeric" name="items[__INDEX__][entry_qty]" class="ui-input" data-inventory-entry-qty placeholder="0">
                <input type="hidden" name="items[__INDEX__][entry_unit]" value="ctn">
            </div>
            <div>
                <label class="ui-label" data-inventory-portion-label>{{ __('Portion') }}</label>
                <input type="number" step="0.001" min="0" inputmode="decimal" name="items[__INDEX__][entry_portion_qty]" class="ui-input" data-inventory-portion-qty placeholder="0">
            </div>
            <div>
                <label class="ui-label">{{ __('Stock qty') }}</label>
                <input type="text" name="items[__INDEX__][quantity]" class="ui-input bg-white font-bold" data-inventory-base-qty readonly required>
                <p class="mt-1 text-[11px] font-medium text-ink-muted" data-inventory-unit-hint> </p>
            </div>
            <div>
                <label class="ui-label">{{ __('Direction') }}</label>
                <select name="items[__INDEX__][direction]" class="ui-input">
                    <option value="in">{{ __('Increase') }}</option>
                    <option value="out">{{ __('Decrease') }}</option>
                </select>
            </div>
            <div>
                <label class="ui-label">{{ __('Line notes') }}</label>
                <input type="text" name="items[__INDEX__][notes]" class="ui-input">
            </div>
            <div class="flex items-end">
                <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white" data-remove-line><x-icon name="trash-2" :size="16" /></button>
            </div>
        </div>
    </template>
</x-layouts.app>
