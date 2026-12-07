<x-layouts.app :title="__('Product Brands')" :subtitle="__('Manage brands for oils, sugar and other catalog items')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Products') }}</p>
                <h1>{{ __('Brands') }}</h1>
                <p>{{ __('Each brand + pack size should be its own product SKU.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('products.index') }}" variant="secondary" size="sm">{{ __('Back to products') }}</x-button>
                <x-button href="{{ route('product-units.index') }}" variant="secondary" size="sm">{{ __('Manage units') }}</x-button>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        <div class="catalog-manage">
            <x-card>
                <x-slot:header>
                    <div>
                        <h2 class="text-[14px] font-extrabold text-ink">{{ __('Add brand') }}</h2>
                        <p class="text-[11px] font-medium text-ink-muted">{{ __('New brands appear immediately on product forms') }}</p>
                    </div>
                </x-slot:header>

                <form method="POST" action="{{ route('product-brands.store') }}" class="space-y-3">
                    @csrf
                    <x-form.input name="name" :label="__('Brand Name')" required :placeholder="__('e.g. Rupchanda')" />
                    <x-form.select name="is_active" :label="__('Status')" required>
                        <option value="1" selected>{{ __('Active') }}</option>
                        <option value="0">{{ __('Inactive') }}</option>
                    </x-form.select>
                    <x-button type="submit" class="w-full">
                        <x-icon name="plus" :size="16" />
                        {{ __('Save Brand') }}
                    </x-button>
                </form>
            </x-card>

            <x-card :padding="false">
                <div class="border-b border-[#e4ebe6] px-3.5 py-3">
                    <h2 class="text-[14px] font-extrabold text-ink">{{ __('All brands') }}</h2>
                    <p class="text-[11px] font-medium text-ink-muted">{{ __('Edit or delete from each card') }}</p>
                </div>

                <div class="catalog-manage-list">
                    @forelse ($brands as $brand)
                        <article class="catalog-manage-item">
                            <div class="catalog-manage-item-head">
                                <div class="min-w-0">
                                    <p class="truncate text-[14px] font-bold text-ink">{{ $brand->name }}</p>
                                    <p class="text-[11px] font-medium text-ink-muted">
                                        {{ $brand->slug }}
                                        · {{ $brand->products_count }} {{ __('Products') }}
                                    </p>
                                </div>
                                @if ($brand->is_active)
                                    <span class="rounded-full bg-accent-mint px-2.5 py-1 text-[11px] font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                @else
                                    <span class="rounded-full bg-accent-coral px-2.5 py-1 text-[11px] font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('product-brands.update', $brand) }}" class="catalog-manage-form">
                                @csrf
                                @method('PUT')
                                <x-form.input name="name" :label="__('Brand Name')" :value="$brand->name" required />
                                <x-form.select name="is_active" :label="__('Status')" required>
                                    <option value="1" @selected($brand->is_active)>{{ __('Active') }}</option>
                                    <option value="0" @selected(! $brand->is_active)>{{ __('Inactive') }}</option>
                                </x-form.select>
                                <div class="catalog-manage-actions">
                                    <x-button type="submit" size="sm" variant="secondary" class="w-full">{{ __('Update') }}</x-button>
                                    <button
                                        type="submit"
                                        form="delete-brand-{{ $brand->id }}"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-accent-coral px-3 py-2 text-[12px] font-bold text-accent-coral-ink"
                                        onclick="return confirm(@js(__('Delete this brand?')))"
                                    >{{ __('Delete') }}</button>
                                </div>
                            </form>

                            <form id="delete-brand-{{ $brand->id }}" method="POST" action="{{ route('product-brands.destroy', $brand) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        </article>
                    @empty
                        <p class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No brands yet.') }}</p>
                    @endforelse
                </div>

                @if ($brands->hasPages())
                    <div class="border-t border-[#e4ebe6] px-3 py-2.5">
                        {{ $brands->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
