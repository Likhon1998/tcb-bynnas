<x-layouts.app :title="__('New Shipment')" :subtitle="__('Record a daily arrival without posting stock')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Shipments') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Create Shipment') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Reference number is assigned automatically. Inventory stays unchanged until receiving is confirmed.') }}</p>
            </div>
            <x-button href="{{ route('shipments.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('shipments.store') }}" class="space-y-2.5">
                @csrf
                @include('shipments._form')
                <div class="form-actions">
                    <x-button href="{{ route('shipments.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="plus" :size="16" /> {{ __('Save Shipment') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>