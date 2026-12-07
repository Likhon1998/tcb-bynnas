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
                    <p class="text-[11px] font-medium text-ink-muted">{{ __('Edit or delete from each card') }}</p>
                </div>

                <div class="catalog-manage-list">
                    @forelse ($categories as $category)
                        <article class="catalog-manage-item">
                            <div class="catalog-manage-item-head">
                                <div class="min-w-0">
                                    <p class="truncate text-[14px] font-bold text-ink">{{ $category->name }}</p>
                                    <p class="text-[11px] font-medium text-ink-muted">
                                        {{ $category->slug }}
                                        · {{ $category->products_count }} {{ __('Products') }}
                                    </p>
                                </div>
                                @if ($category->is_active)
                                    <span class="rounded-full bg-accent-mint px-2.5 py-1 text-[11px] font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                @else
                                    <span class="rounded-full bg-accent-coral px-2.5 py-1 text-[11px] font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('product-categories.update', $category) }}" class="catalog-manage-form">
                                @csrf
                                @method('PUT')
                                <x-form.input name="name" :label="__('Category Name')" :value="$category->name" required />
                                <x-form.input name="sort_order" type="number" :label="__('Sort order')" :value="$category->sort_order" min="0" />
                                <x-form.select name="is_active" :label="__('Status')" required>
                                    <option value="1" @selected($category->is_active)>{{ __('Active') }}</option>
                                    <option value="0" @selected(! $category->is_active)>{{ __('Inactive') }}</option>
                                </x-form.select>
                                <x-form.textarea name="description" :label="__('Description')" :value="$category->description" rows="2" />
                                <div class="catalog-manage-actions">
                                    <x-button type="submit" size="sm" variant="secondary" class="w-full">{{ __('Update') }}</x-button>
                                    <button
                                        type="submit"
                                        form="delete-category-{{ $category->id }}"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-accent-coral px-3 py-2 text-[12px] font-bold text-accent-coral-ink"
                                        onclick="return confirm(@js(__('Delete this category?')))"
                                    >{{ __('Delete') }}</button>
                                </div>
                            </form>

                            <form id="delete-category-{{ $category->id }}" method="POST" action="{{ route('product-categories.destroy', $category) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        </article>
                    @empty
                        <p class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No categories yet.') }}</p>
                    @endforelse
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
