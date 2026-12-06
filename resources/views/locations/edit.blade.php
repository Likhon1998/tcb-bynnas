<x-layouts.app :title="__('Edit location')" :subtitle="__('Update location details')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Locations') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit') }} {{ $location->name }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Code') }}: {{ $location->code }}</p>
            </div>
            <x-button href="{{ route('locations.show', $location) }}" variant="secondary">
                {{ __('View details') }}
            </x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('locations.update', $location) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('locations._form', ['location' => $location])

                <div class="flex flex-wrap items-center justify-end gap-3 form-actions">
                    <x-button href="{{ route('locations.show', $location) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">
                        <x-icon name="pencil" :size="16" />
                        {{ __('Update Location') }}
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>