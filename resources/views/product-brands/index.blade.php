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
                    <p class="text-[11px] font-medium text-ink-muted">{{ __('Edit inline in the list') }}</p>
                </div>

                <div class="catalog-manage-table-wrap">
                    <table class="catalog-manage-table">
                        <thead>
                            <tr>
                                <th>{{ __('Brand Name') }}</th>
                                <th>{{ __('Products') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($brands as $brand)
                                <tr>
                                    <td colspan="4" class="!p-0">
                                        <form method="POST" action="{{ route('product-brands.update', $brand) }}" class="catalog-manage-row catalog-manage-row-brand">
                                            @csrf
                                            @method('PUT')
                                            <div class="catalog-manage-cell">
                                                <input
                                                    type="text"
                                                    name="name"
                                                    value="{{ $brand->name }}"
                                                    class="ui-input"
                                                    required
                                                    aria-label="{{ __('Brand Name') }}"
                                                >
                                                <p class="catalog-manage-sub">{{ $brand->slug }}</p>
                                            </div>
                                            <div class="catalog-manage-cell catalog-manage-meta">
                                                {{ number_format($brand->products_count) }}
                                            </div>
                                            <div class="catalog-manage-cell">
                                                <select name="is_active" class="ui-input" required aria-label="{{ __('Status') }}">
                                                    <option value="1" @selected($brand->is_active)>{{ __('Active') }}</option>
                                                    <option value="0" @selected(! $brand->is_active)>{{ __('Inactive') }}</option>
                                                </select>
                                            </div>
                                            <div class="catalog-manage-cell catalog-manage-row-actions">
                                                <x-button type="submit" size="sm" variant="secondary">{{ __('Update') }}</x-button>
                                                <button
                                                    type="submit"
                                                    form="delete-brand-{{ $brand->id }}"
                                                    class="catalog-manage-delete"
                                                    onclick="return confirm(@js(__('Delete this brand?')))"
                                                >{{ __('Delete') }}</button>
                                            </div>
                                        </form>
                                        <form id="delete-brand-{{ $brand->id }}" method="POST" action="{{ route('product-brands.destroy', $brand) }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No brands yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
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
