<x-layouts.app :title="__('Product Units')" :subtitle="__('Dynamically manage measurement units')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Products') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Units') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Define units such as kg, liter, bag, and carton for the catalog.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('products.index') }}" variant="secondary">{{ __('Back to products') }}</x-button>
                <x-button href="{{ route('product-brands.index') }}" variant="secondary">{{ __('Brands') }}</x-button>
                <x-button href="{{ route('product-categories.index') }}" variant="secondary">{{ __('Categories') }}</x-button>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="danger">{{ $errors->first() }}</x-alert>
        @endif

        <div class="grid gap-4 lg:grid-cols-5">
            <x-card class="lg:col-span-2">
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">{{ __('Add unit') }}</h2>
                        <p class="text-xs font-medium text-ink-muted">{{ __('New units appear immediately on product forms') }}</p>
                    </div>
                </x-slot:header>

                <form method="POST" action="{{ route('product-units.store') }}" class="space-y-4">
                    @csrf
                    <x-form.input name="name" :label="__('Unit Name')" required :placeholder="__('e.g. Kilogram')" />
                    <x-form.input name="abbreviation" :label="__('Abbreviation')" required :placeholder="__('e.g. kg')" />
                    <x-form.select name="is_active" :label="__('Status')" required>
                        <option value="1" selected>{{ __('Active') }}</option>
                        <option value="0">{{ __('Inactive') }}</option>
                    </x-form.select>
                    <x-button type="submit" class="w-full">
                        <x-icon name="plus" :size="16" />
                        {{ __('Save Unit') }}
                    </x-button>
                </form>
            </x-card>

            <x-card class="lg:col-span-3" :padding="false">
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <x-table.th>{{ __('Unit') }}</x-table.th>
                                <x-table.th>{{ __('Products') }}</x-table.th>
                                <x-table.th>{{ __('Status') }}</x-table.th>
                                <x-table.th>{{ __('Update') }}</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($units as $unit)
                                <tr>
                                    <x-table.td>
                                        <p class="font-bold text-ink">{{ $unit->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $unit->abbreviation }}</p>
                                    </x-table.td>
                                    <x-table.td>{{ $unit->products_count }}</x-table.td>
                                    <x-table.td>
                                        @if ($unit->is_active)
                                            <span class="rounded-full bg-accent-mint px-2.5 py-1 text-xs font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                        @else
                                            <span class="rounded-full bg-accent-coral px-2.5 py-1 text-xs font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                        @endif
                                    </x-table.td>
                                    <x-table.td>
                                        <form method="POST" action="{{ route('product-units.update', $unit) }}" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="name" value="{{ $unit->name }}" class="ui-input" required>
                                            <input type="text" name="abbreviation" value="{{ $unit->abbreviation }}" class="ui-input" required>
                                            <select name="is_active" class="ui-input">
                                                <option value="1" @selected($unit->is_active)>{{ __('Active') }}</option>
                                                <option value="0" @selected(! $unit->is_active)>{{ __('Inactive') }}</option>
                                            </select>
                                            <x-button type="submit" size="sm" variant="secondary">{{ __('Update') }}</x-button>
                                        </form>
                                        <form method="POST" action="{{ route('product-units.destroy', $unit) }}" class="mt-2" onsubmit="return confirm(@js(__('Delete this unit?')))">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" size="sm" variant="danger">{{ __('Delete') }}</x-button>
                                        </form>
                                    </x-table.td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No units yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($units->hasPages())
                    <div class="border-t border-sidebar-border px-3 py-2.5">
                        {{ $units->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>