<x-layouts.app :title="__('Create Shipment')" :subtitle="__('Record the chalan for admin approval')">
    <div class="page-stack shipment-form-page">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Shipments') }}</p>
                <h1>{{ __('Create Shipment') }}</h1>
                <p>{{ __('Fill chalan details, enter packs from the truck, and upload the chalan photo. Stock is added only after admin approval.') }}</p>
            </div>
        </div>

        <nav class="shipment-steps" aria-label="{{ __('Chalan steps') }}">
            <div class="shipment-step is-active">
                <span class="shipment-step-num">1</span>
                <span class="shipment-step-copy">
                    <strong>{{ __('Chalan info') }}</strong>
                    <small>{{ __('Where, when, truck') }}</small>
                </span>
            </div>
            <div class="shipment-step-line" aria-hidden="true"></div>
            <div class="shipment-step">
                <span class="shipment-step-num">2</span>
                <span class="shipment-step-copy">
                    <strong>{{ __('Products') }}</strong>
                    <small>{{ __('Packs from truck') }}</small>
                </span>
            </div>
            <div class="shipment-step-line" aria-hidden="true"></div>
            <div class="shipment-step">
                <span class="shipment-step-num">3</span>
                <span class="shipment-step-copy">
                    <strong>{{ __('Admin approval') }}</strong>
                    <small>{{ __('Stock after review') }}</small>
                </span>
            </div>
        </nav>

        <form method="POST" action="{{ route('shipments.store') }}" enctype="multipart/form-data" class="shipment-doc">
            @csrf
            @include('shipments._form')

            <div class="shipment-footer">
                <p class="shipment-footer-note">{{ __('Saving sends this chalan for admin approval. Stock stays unchanged until it is approved.') }}</p>
                <div class="shipment-footer-actions">
                    <x-button href="{{ route('shipments.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit"><x-icon name="circle-check" :size="16" /> {{ __('Save chalan') }}</x-button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
