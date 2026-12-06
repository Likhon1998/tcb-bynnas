<x-layouts.app :title="__('Product Categories')" :subtitle="__('Dynamically manage catalog categories')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Products') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Categories') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Add and maintain categories used by the central product catalog.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('products.index') }}" variant="secondary">{{ __('Back to products') }}</x-button>
                <x-button href="{{ route('product-units.index') }}" variant="secondary">{{ __('Manage units') }}</x-button>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        <div class="grid gap-4 lg:grid-cols-5">
            <x-card class="lg:col-span-2">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Add category') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('New categories are available immediately on product forms') }}</p>
                    </div>
                </x-slot:header>

                <form method="POST" action="{{ route('product-categories.store') }}" class="space-y-4">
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

            <x-card class="lg:col-span-3" :padding="false">
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Category') }}</x-table.th>
                                <x-table.th>{{ __('Products') }}</x-table.th>
                                <x-table.th>{{ __('Status') }}</x-table.th>
                                <x-table.th>{{ __('Update') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <x-table.td>
                                        <p class="font-bold text-ink">{{ $category->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $category->slug }}</p>
                                    </x-table.td>
                                    <x-table.td>{{ $category->products_count }}</x-table.td>
                                    <x-table.td>
                                        @if ($category->is_active)
                                            <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                        @else
                                            <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                        @endif
                                    </x-table.td>
                                    <x-table.td>
                                        <form method="POST" action="{{ route('product-categories.update', $category) }}" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="name" value="{{ $category->name }}" class="ui-input" required>
                                            <input type="number" name="sort_order" value="{{ $category->sort_order }}" class="ui-input" min="0">
                                            <select name="is_active" class="ui-input">
                                                <option value="1" @selected($category->is_active)>{{ __('Active') }}</option>
                                                <option value="0" @selected(! $category->is_active)>{{ __('Inactive') }}</option>
                                            </select>
                                            <textarea name="description" class="ui-input" rows="2">{{ $category->description }}</textarea>
                                            <div class="flex gap-2">
                                                <x-button type="submit" size="sm" variant="secondary">{{ __('Update') }}</x-button>
                                            </div>
                                        </form>
                                        <form method="POST" action="{{ route('product-categories.destroy', $category) }}" class="mt-2" onsubmit="return confirm(@js(__('Delete this category?')))">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" size="sm" variant="danger">{{ __('Delete') }}</x-button>
                                        </form>
                                    </x-table.td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No categories yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($categories->hasPages())
                    <div class="border-t border-sidebar-border px-3 py-2.5">
                        {{ $categories->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>