<x-layouts.app :title="__('Add product')" :subtitle="__('Create a centrally defined catalog item')">
    <div class="form-page product-create-page">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Products') }}</p>
                <h1>{{ __('Add product') }}</h1>
                <p>{{ __('This will not create stock at any location automatically.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('products.index') }}" variant="secondary" size="sm">
                    <x-icon name="arrow-left" :size="14" />
                    {{ __('Back') }}
                </x-button>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        @if ($categories->isEmpty() || $units->isEmpty())
            <x-alert type="warning">
                {{ __('Please create at least one') }}
                <a href="{{ route('product-categories.index') }}" class="font-bold underline">{{ __('category') }}</a>
                {{ __('and one') }}
                <a href="{{ route('product-units.index') }}" class="font-bold underline">{{ __('unit') }}</a>
                {{ __('before adding products.') }}
            </x-alert>
        @endif

        <x-card :padding="false">
            <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="product-create-form">
                @csrf
                <div class="product-create-body">
                    @include('products._form', ['categories' => $categories, 'units' => $units, 'brands' => $brands])
                </div>

                <div class="product-create-actions">
                    <x-button href="{{ route('products.index') }}" variant="ghost" size="sm">{{ __('Cancel') }}</x-button>
                    <x-button type="submit" size="sm" data-product-save :disabled="$categories->isEmpty() || $units->isEmpty()">
                        <x-icon name="plus" :size="14" />
                        {{ __('Save Product') }}
                    </x-button>
                </div>
            </form>
        </x-card>

        @include('products._quick-modals')
    </div>
</x-layouts.app>
