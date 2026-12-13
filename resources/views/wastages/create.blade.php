<x-layouts.app :title="__('Record wastage')" :subtitle="__('Deduct wasted stock from a location immediately')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-lg font-bold text-ink">{{ __('Record wastage') }}</h1>
            <x-button href="{{ route('wastages.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('wastages.store') }}" enctype="multipart/form-data" class="space-y-2.5" data-inventory-lines>
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.select name="location_id" :label="__('Location')" :required="true">
                        <option value="">{{ __('Select location') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', $selectedLocation) === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="wastage_date" :label="__('Wastage date')" type="date" :value="old('wastage_date', now()->toDateString())" :required="true" />
                    <x-form.select name="reason" :label="__('Reason')" :required="true">
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason->value }}" @selected(old('reason', 'spoilage') === $reason->value)>{{ $reason->label() }}</option>
                        @endforeach
                    </x-form.select>
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-ink">
                    <input type="checkbox" name="allow_negative" value="1" @checked(old('allow_negative')) class="rounded border-sidebar-border">
                    {{ __('Explicitly authorize negative stock for this posting') }}
                </label>

                @error('items')
                    <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror

                <div class="space-y-3" data-lines>
                    @php
                        $oldItems = old('items', [[
                            'product_id' => request('product_id'),
                            'quantity' => '',
                            'notes' => '',
                        ]]);
                    @endphp
                    @foreach ($oldItems as $index => $item)
                        <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.5fr_0.8fr_1fr_auto]" data-line>
                            <div>
                                <label class="ui-label">{{ __('Product') }}</label>
                                <select name="items[{{ $index }}][product_id]" class="ui-input" required>
                                    <option value="">{{ __('Select product') }}</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected((string) ($item['product_id'] ?? '') === (string) $product->id)>{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">{{ __('Quantity') }}</label>
                                <input type="number" step="0.001" min="0.001" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? '' }}" class="ui-input" required>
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

                <template data-line-template>
                    <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.5fr_0.8fr_1fr_auto]" data-line>
                        <div>
                            <label class="ui-label">{{ __('Product') }}</label>
                            <select name="items[__INDEX__][product_id]" class="ui-input" required>
                                <option value="">{{ __('Select product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label">{{ __('Quantity') }}</label>
                            <input type="number" step="0.001" min="0.001" name="items[__INDEX__][quantity]" value="1" class="ui-input" required>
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

                <x-button type="button" variant="secondary" size="sm" data-add-line><x-icon name="plus" :size="14" /> {{ __('Add line') }}</x-button>
                <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes')" rows="2" />

                @include('wastages._evidence-fields', ['photoInputId' => 'evidence_photos'])

                <div class="flex justify-end gap-2">
                    <x-button href="{{ route('wastages.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Post wastage') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
