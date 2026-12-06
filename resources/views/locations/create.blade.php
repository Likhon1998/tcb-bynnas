<x-layouts.app :title="__('Add location')" :subtitle="__('Create an independent business unit')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Locations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Add location') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">
                    {{ __('New locations operate independently with their own inventory, sales and staff.') }}
                </p>
            </div>
            <x-button href="{{ route('locations.index') }}" variant="secondary">
                {{ __('Back') }}
            </x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('locations.store') }}" class="space-y-2.5">
                @csrf
                @include('locations._form')

                <div class="form-actions">
                    <x-button href="{{ route('locations.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">
                        <x-icon name="plus" :size="16" />
                        {{ __('Save Location') }}
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>