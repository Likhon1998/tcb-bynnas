<x-layouts.app :title="__('Edit product')" :subtitle="__('Update catalog details without changing stock')">
    <div class="form-page">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Products') }}</p>
                <h1>{{ __('Edit') }} {{ $product->name }}</h1>
                <p>{{ __('SKU') }}: {{ $product->sku }}</p>
            </div>
            <div class="page-toolbar-actions">
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-3 py-1.5 text-[12px] font-semibold text-ink hover:bg-brand-50"
                    data-detail-preview
                    data-url="{{ route('products.show', [$product, 'modal' => 1]) }}"
                    data-title="{{ $product->name }}"
                    data-subtitle="{{ $product->sku }}"
                    data-loading="{{ __('Loading…') }}"
                >
                    <x-icon name="eye" :size="14" />
                    {{ __('View details') }}
                </button>
            </div>
        </div>

        <x-card>
            <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('products._form', [
                    'product' => $product,
                    'categories' => $categories,
                    'units' => $units,
                    'brands' => $brands,
                ])

                <div class="form-actions">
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
