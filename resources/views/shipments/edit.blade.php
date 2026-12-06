<x-layouts.app :title="__('Edit shipment')" :subtitle="__('Update pending shipment details before receiving')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Shipments') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit') }} {{ $shipment->reference_number }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Confirmed shipments cannot be edited after inventory has been posted.') }}</p>
            </div>
            <x-button href="{{ route('shipments.show', $shipment) }}" variant="secondary">{{ __('View') }}</x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('shipments._form')
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('shipments.show', $shipment) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="pencil" :size="16" /> {{ __('Update Shipment') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>