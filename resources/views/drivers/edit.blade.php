<x-layouts.app :title="__('Edit Driver')" :subtitle="__('Update transporter details')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Drivers') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit') }} {{ $driver->name }}</h1>
            </div>
            <x-button href="{{ route('drivers.show', $driver) }}" variant="secondary">{{ __('View details') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('drivers.update', $driver) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('drivers._form', ['driver' => $driver])
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('drivers.show', $driver) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="pencil" :size="16" /> {{ __('Update Driver') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>