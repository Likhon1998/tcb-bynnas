<x-layouts.app :title="__('Add Vehicle')" :subtitle="__('Register a transport vehicle')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Vehicles') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Add Vehicle') }}</h1>
            </div>
            <x-button href="{{ route('vehicles.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('vehicles.store') }}" class="space-y-2.5">
                @csrf
                @include('vehicles._form', ['drivers' => $drivers])
                <div class="form-actions">
                    <x-button href="{{ route('vehicles.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="plus" :size="16" /> {{ __('Save Vehicle') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>