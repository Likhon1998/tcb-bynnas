<x-layouts.app :title="__('Edit Vehicle')" :subtitle="__('Update vehicle registration details')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Vehicles') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit') }} {{ $vehicle->displayName() }}</h1>
            </div>
            <x-button href="{{ route('vehicles.show', $vehicle) }}" variant="secondary">{{ __('View details') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('vehicles._form', ['vehicle' => $vehicle, 'drivers' => $drivers])
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('vehicles.show', $vehicle) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="pencil" :size="16" /> {{ __('Update Vehicle') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>