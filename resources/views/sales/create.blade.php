<x-layouts.app :title="__('New Sale / Distribution')" :subtitle="__('Post all products for a date in one go. You can post multiple times the same day.')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Sales') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Create Transaction') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Add every product sold together, pick the sale date, and post. Same day can have many posts.') }}</p>
            </div>
            <x-button href="{{ route('sales.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        @if (! $selectedLocationId)
            <x-card>
                <form method="GET" action="{{ route('sales.create') }}" class="grid gap-3 md:grid-cols-4">
                    <x-form.select name="location_id" :label="__('Location')" :required="true">
                        <option value="">{{ __('Select location') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) request('location_id') === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="sale_date" :label="__('Sale date')" type="date" :value="old('sale_date', $selectedDate)" :required="true" />
                    <x-form.select name="transaction_type" :label="__('Type')">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($selectedType === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </x-form.select>
                    <div class="flex items-end"><x-button type="submit" variant="secondary">{{ __('Continue') }}</x-button></div>
                </form>
            </x-card>
        @else
            <x-card>
                <form method="POST" action="{{ route('sales.store') }}" class="space-y-2.5">
                    @csrf
                    @include('sales._form')
                    <div class="form-actions">
                        <x-button href="{{ route('sales.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                        <x-button type="submit">{{ __('Post sale') }}</x-button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
</x-layouts.app>
