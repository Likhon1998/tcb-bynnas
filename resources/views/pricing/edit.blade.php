<x-layouts.app :title="__('Update Price')" :subtitle="__('Change location selling price and record history')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Pricing') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Update Price') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ $price->product?->name }} · {{ $price->location?->name }}</p>
            </div>
            <x-button href="{{ route('pricing.show', $price) }}" variant="secondary">{{ __('View') }}</x-button>
        </div>

        <x-alert type="warning">
            {{ __('Updating this price records history and affects only new sales. Completed sales keep the unit price saved on each sale line.') }}
        </x-alert>

        <x-card>
            <form method="POST" action="{{ route('pricing.update', $price) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="ui-label">{{ __('Location') }}</label>
                        <input type="text" class="ui-input bg-surface" value="{{ $price->location?->name }}" readonly>
                    </div>
                    <div>
                        <label class="ui-label">{{ __('Product') }}</label>
                        <input type="text" class="ui-input bg-surface" value="{{ $price->product?->name }}" readonly>
                    </div>
                    <x-form.input name="selling_price" :label="__('Selling Price')" type="number" step="0.01" min="0" :value="old('selling_price', $price->selling_price)" :required="true" />
                    <x-form.input name="effective_from" :label="__('Effective Date')" type="date" :value="old('effective_from', $price->effective_from?->format('Y-m-d') ?? now()->toDateString())" :required="true" />
                    <x-form.input name="reason" :label="__('Reason')" :value="old('reason', __('Price update'))" />
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-ink">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $price->is_active)) class="rounded border-sidebar-border">
                    {{ __('Active') }}
                </label>
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('pricing.show', $price) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Update Price') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>