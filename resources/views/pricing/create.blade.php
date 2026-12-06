<x-layouts.app :title="__('Set Location Price')" :subtitle="__('Assign a selling price for one product at one location')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Pricing') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Set Product Price') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Prices are location-specific. There is no shared global selling price.') }}</p>
            </div>
            <x-button href="{{ route('pricing.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('pricing.store') }}" class="space-y-2.5">
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.select name="location_id" :label="__('Location')" :required="true">
                        <option value="">{{ __('Select location') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', $selectedLocationId) === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="product_id" :label="__('Product')" :required="true">
                        <option value="">{{ __('Select product') }}</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id', $selectedProductId) === (string) $product->id)>
                                {{ $product->name }} ({{ $product->sku }})
                            </option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="selling_price" :label="__('Selling Price')" type="number" step="0.01" min="0" :value="old('selling_price')" :required="true" />
                    <x-form.input name="effective_from" :label="__('Effective Date')" type="date" :value="old('effective_from', now()->toDateString())" :required="true" />
                    <x-form.input name="reason" :label="__('Reason')" :value="old('reason', __('Initial location price'))" />
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-ink">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-sidebar-border">
                    {{ __('Active (available when creating sales)') }}
                </label>
                <div class="form-actions">
                    <x-button href="{{ route('pricing.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Save Price') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>