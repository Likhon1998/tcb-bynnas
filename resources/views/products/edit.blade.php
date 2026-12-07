<x-layouts.app :title="__('Edit product')" :subtitle="__('Update catalog details without changing stock')">
    <div class="form-page product-create-page">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Products') }}</p>
                <h1>{{ __('Edit') }} {{ $product->name }}</h1>
                <p>{{ __('SKU') }}: {{ $product->sku }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('products.show', $product) }}" variant="secondary" size="sm">
                    <x-icon name="arrow-left" :size="14" />
                    {{ __('Back') }}
                </x-button>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        <x-card :padding="false">
            <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" class="product-create-form">
                @csrf
                @method('PUT')
                <div class="product-create-body">
                    @include('products._form', [
                        'product' => $product,
                        'categories' => $categories,
                        'units' => $units,
                        'brands' => $brands,
                    ])
                </div>

                <div class="product-create-actions">
                    <x-button href="{{ route('products.show', $product) }}" variant="ghost" size="sm">{{ __('Cancel') }}</x-button>
                    <x-button type="submit" size="sm">
                        <x-icon name="check" :size="14" />
                        {{ __('Update Product') }}
                    </x-button>
                </div>
            </form>
        </x-card>

        @include('products._quick-modals')
    </div>
</x-layouts.app>
