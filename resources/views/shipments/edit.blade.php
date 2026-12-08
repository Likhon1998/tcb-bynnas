<x-layouts.app :title="__('Edit shipment')" :subtitle="__('Update shipment details')">
    <div class="page-stack shipment-form-page">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Shipments') }}</p>
                <h1>{{ __('Edit') }} {{ $shipment->reference_number }}</h1>
                <p>{{ __('Confirmed shipments cannot be edited after inventory has been posted.') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="shipment-doc">
            @csrf
            @method('PUT')
            @include('shipments._form')

            <div class="shipment-footer">
                <p class="shipment-footer-note">{{ __('Update details, then save.') }}</p>
                <div class="shipment-footer-actions">
                    <x-button href="{{ route('shipments.show', $shipment) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="circle-check" :size="16" /> {{ __('Update Shipment') }}</x-button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
