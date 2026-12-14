<x-layouts.app :title="__('Product Categories')" :subtitle="__('Dynamically manage catalog categories')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Products') }}</p>
                <h1>{{ __('Categories') }}</h1>
                <p>{{ __('Add and maintain categories used by the central product catalog.') }}</p>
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
                        <h2 class="text-[14px] font-extrabold text-ink">{{ __('Add category') }}</h2>
                        <p class="text-[11px] font-medium text-ink-muted">{{ __('New categories are available immediately on product forms') }}</p>
                    </div>
                </x-slot:header>

                <form method="POST" action="{{ route('product-categories.store') }}" class="space-y-3">
                    @csrf
                    <x-form.input name="name" :label="__('Category Name')" required :placeholder="__('e.g. Rice & Grains')" />
                    <x-form.input name="sort_order" type="number" :label="__('Sort order')" :value="old('sort_order', 0)" min="0" />
                    <x-form.select name="is_active" :label="__('Status')" required>
                        <option value="1" selected>{{ __('Active') }}</option>
                        <option value="0">{{ __('Inactive') }}</option>
                    </x-form.select>
                    <x-form.textarea name="description" :label="__('Description')" rows="3" />
                    <x-button type="submit" class="w-full">
                        <x-icon name="plus" :size="16" />
                        {{ __('Save Category') }}
                    </x-button>
                </form>
            </x-card>

            <x-card :padding="false">
                <div class="border-b border-[#e4ebe6] px-3.5 py-3">
                    <h2 class="text-[14px] font-extrabold text-ink">{{ __('All categories') }}</h2>
                    <p class="text-[11px] font-medium text-ink-muted">{{ __('Edit inline in the list') }}</p>
                </div>

                <div class="catalog-manage-table-wrap">
                    <table class="catalog-manage-table">
                        <thead>
                            <tr>
                                <th>{{ __('Category Name') }}</th>
                                <th>{{ __('Sort order') }}</th>
                                <th>{{ __('Products') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td colspan="5" class="!p-0">
                                        <form method="POST" action="{{ route('product-categories.update', $category) }}" class="catalog-manage-row catalog-manage-row-category">
                                            @csrf
                                            @method('PUT')
                                            <div class="catalog-manage-cell">
                                                <input
                                                    type="text"
                                                    name="name"
                                                    value="{{ $category->name }}"
                                                    class="ui-input"
                                                    required
                                                    aria-label="{{ __('Category Name') }}"
                                                >
                                                <p class="catalog-manage-sub">{{ $category->slug }}</p>
                                                <input type="hidden" name="description" value="{{ $category->description }}">
                                            </div>
                                            <div class="catalog-manage-cell">
                                                <input
                                                    type="number"
                                                    name="sort_order"
                                                    value="{{ $category->sort_order }}"
                                                    min="0"
                                                    class="ui-input"
                                                    aria-label="{{ __('Sort order') }}"
                                                >
                                            </div>
                                            <div class="catalog-manage-cell catalog-manage-meta">
                                                {{ number_format($category->products_count) }}
                                            </div>
                                            <div class="catalog-manage-cell">
                                                <select name="is_active" class="ui-input" required aria-label="{{ __('Status') }}">
                                                    <option value="1" @selected($category->is_active)>{{ __('Active') }}</option>
                                                    <option value="0" @selected(! $category->is_active)>{{ __('Inactive') }}</option>
                                                </select>
                                            </div>
                                            <div class="catalog-manage-cell catalog-manage-row-actions">
                                                <x-button type="submit" size="sm" variant="secondary">{{ __('Update') }}</x-button>
                                                <button
                                                    type="submit"
                                                    form="delete-category-{{ $category->id }}"
                                                    class="catalog-manage-delete"
                                                    onclick="return confirm(@js(__('Delete this category?')))"
                                                >{{ __('Delete') }}</button>
                                            </div>
                                        </form>
                                        <form id="delete-category-{{ $category->id }}" method="POST" action="{{ route('product-categories.destroy', $category) }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No categories yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($categories->hasPages())
                    <div class="border-t border-[#e4ebe6] px-3 py-2.5">
                        {{ $categories->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
