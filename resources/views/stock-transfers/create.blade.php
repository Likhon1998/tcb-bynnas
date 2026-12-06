<x-layouts.app :title="__('New transfer')" :subtitle="__('Remove from source now; receive later at destination')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-lg font-bold text-ink">{{ __('New transfer') }}</h1>
            <x-button href="{{ route('stock-transfers.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('stock-transfers.store') }}" class="space-y-2.5" data-inventory-lines>
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.select name="from_location_id" :label="__('From location')" :required="true">
                        <option value="">{{ __('Select source') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('from_location_id', $selectedFrom) === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="to_location_id" :label="__('To location')" :required="true">
                        <option value="">{{ __('Select destination') }}</option>
                        @foreach ($allLocations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('to_location_id') === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="transfer_date" :label="__('Transfer date')" type="date" :value="old('transfer_date', now()->toDateString())" :required="true" />
                </div>

                @error('items')
                    <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror

                <div class="space-y-3" data-lines>
                    <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.5fr_1fr_auto]" data-line>
                        <div>
                            <label class="ui-label">{{ __('Product') }}</label>
                            <select name="items[0][product_id]" class="ui-input" required>
                                <option value="">{{ __('Select product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label">{{ __('Quantity') }}</label>
                            <input type="number" step="0.001" min="0.001" name="items[0][quantity]" value="1" class="ui-input" required>
                        </div>
                        <div class="flex items-end">
                            <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white" data-remove-line><x-icon name="trash-2" :size="16" /></button>
                        </div>
                    </div>
                </div>
                <template data-line-template>
                    <div class="grid gap-3 rounded-2xl bg-surface p-3 md:grid-cols-[1.5fr_1fr_auto]" data-line>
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
                        <div class="flex items-end">
                            <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white" data-remove-line><x-icon name="trash-2" :size="16" /></button>
                        </div>
                    </div>
                </template>

                <x-button type="button" variant="secondary" size="sm" data-add-line><x-icon name="plus" :size="14" /> {{ __('Add line') }}</x-button>
                <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes')" rows="2" />

                <div class="flex justify-end gap-2">
                    <x-button href="{{ route('stock-transfers.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Create transfer') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>