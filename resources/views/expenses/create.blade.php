<x-layouts.app :title="__('Add expense')" :subtitle="__('Add a daily cost against today’s sales')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-lg font-bold text-ink">{{ __('Add expense') }}</h1>
            <x-button href="{{ route('expenses.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('expenses.store') }}" class="space-y-4" data-inventory-lines data-expense-form>
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.select name="location_id" :label="__('Location')" :required="true">
                        <option value="">{{ __('Select location') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', $selectedLocation) === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input
                        name="expense_date"
                        type="date"
                        :label="__('Date')"
                        :value="old('expense_date', request('date', now()->toDateString()))"
                        :required="true"
                    />
                </div>

                @error('items')
                    <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror

                <div class="space-y-3" data-lines>
                    @php $oldItems = old('items', [['title' => '', 'amount' => '', 'notes' => '']]); @endphp
                    @foreach ($oldItems as $index => $item)
                        <div class="grid grid-cols-[minmax(0,1.5fr)_minmax(5.5rem,0.7fr)_minmax(0,1.2fr)_auto] items-end gap-2 rounded-2xl bg-surface p-3 sm:gap-3" data-line>
                            <div class="min-w-0">
                                <label class="ui-label">{{ __('Title') }} <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    name="items[{{ $index }}][title]"
                                    value="{{ $item['title'] ?? '' }}"
                                    class="ui-input"
                                    placeholder="{{ __('Tea, labour, transport...') }}"
                                    required
                                >
                                @error("items.$index.title")
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="min-w-0">
                                <label class="ui-label">{{ __('Amount') }} <span class="text-red-500">*</span></label>
                                <input
                                    type="number"
                                    name="items[{{ $index }}][amount]"
                                    value="{{ $item['amount'] ?? '' }}"
                                    class="ui-input"
                                    step="0.01"
                                    min="0.01"
                                    inputmode="decimal"
                                    data-expense-amount
                                    required
                                >
                                @error("items.$index.amount")
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="min-w-0">
                                <label class="ui-label">{{ __('Notes') }}</label>
                                <input type="text" name="items[{{ $index }}][notes]" value="{{ $item['notes'] ?? '' }}" class="ui-input">
                            </div>
                            <div class="pb-0.5">
                                <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white" data-remove-line title="{{ __('Remove') }}">
                                    <x-icon name="trash-2" :size="16" />
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-sidebar-border bg-surface px-3 py-2.5">
                    <p class="text-sm font-bold text-ink">{{ __('Total spend') }}</p>
                    <p class="text-lg font-extrabold tracking-tight text-accent-coral-ink" data-expense-total>৳ 0.00</p>
                </div>

                <x-button type="button" variant="secondary" size="sm" data-add-line>
                    <x-icon name="plus" :size="14" /> {{ __('Add another expense') }}
                </x-button>

                <div class="flex justify-end gap-3 border-t border-sidebar-border pt-5">
                    <x-button href="{{ route('expenses.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Save expenses') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    <template id="inventory-line-template">
        <div class="grid grid-cols-[minmax(0,1.5fr)_minmax(5.5rem,0.7fr)_minmax(0,1.2fr)_auto] items-end gap-2 rounded-2xl bg-surface p-3 sm:gap-3" data-line>
            <div class="min-w-0">
                <label class="ui-label">{{ __('Title') }} <span class="text-red-500">*</span></label>
                <input
                    type="text"
                    name="items[__INDEX__][title]"
                    class="ui-input"
                    placeholder="{{ __('Tea, labour, transport...') }}"
                    required
                >
            </div>
            <div class="min-w-0">
                <label class="ui-label">{{ __('Amount') }} <span class="text-red-500">*</span></label>
                <input
                    type="number"
                    name="items[__INDEX__][amount]"
                    class="ui-input"
                    step="0.01"
                    min="0.01"
                    inputmode="decimal"
                    data-expense-amount
                    required
                >
            </div>
            <div class="min-w-0">
                <label class="ui-label">{{ __('Notes') }}</label>
                <input type="text" name="items[__INDEX__][notes]" class="ui-input">
            </div>
            <div class="pb-0.5">
                <button type="button" class="rounded-xl p-2 text-ink-muted hover:bg-white" data-remove-line title="{{ __('Remove') }}">
                    <x-icon name="trash-2" :size="16" />
                </button>
            </div>
        </div>
    </template>
</x-layouts.app>
