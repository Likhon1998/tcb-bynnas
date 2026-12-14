<x-layouts.app :title="__('Product Units')" :subtitle="__('Dynamically manage measurement units')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Products') }}</p>
                <h1>{{ __('Units') }}</h1>
                <p>{{ __('Define units such as kg, liter, bag, and carton for the catalog.') }}</p>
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
                        <h2 class="text-[14px] font-extrabold text-ink">{{ __('Add unit') }}</h2>
                        <p class="text-[11px] font-medium text-ink-muted">{{ __('New units appear immediately on product forms') }}</p>
                    </div>
                </x-slot:header>

                <form method="POST" action="{{ route('product-units.store') }}" class="space-y-3">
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

            <x-card :padding="false">
                <div class="border-b border-[#e4ebe6] px-3.5 py-3">
                    <h2 class="text-[14px] font-extrabold text-ink">{{ __('All units') }}</h2>
                    <p class="text-[11px] font-medium text-ink-muted">{{ __('Edit inline in the list') }}</p>
                </div>

                <div class="catalog-manage-table-wrap">
                    <table class="catalog-manage-table">
                        <thead>
                            <tr>
                                <th>{{ __('Unit Name') }}</th>
                                <th>{{ __('Abbreviation') }}</th>
                                <th>{{ __('Products') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($units as $unit)
                                <tr>
                                    <td colspan="5" class="!p-0">
                                        <form method="POST" action="{{ route('product-units.update', $unit) }}" class="catalog-manage-row">
                                            @csrf
                                            @method('PUT')
                                            <div class="catalog-manage-cell">
                                                <input
                                                    type="text"
                                                    name="name"
                                                    value="{{ $unit->name }}"
                                                    class="ui-input"
                                                    required
                                                    aria-label="{{ __('Unit Name') }}"
                                                >
                                            </div>
                                            <div class="catalog-manage-cell">
                                                <input
                                                    type="text"
                                                    name="abbreviation"
                                                    value="{{ $unit->abbreviation }}"
                                                    class="ui-input"
                                                    required
                                                    aria-label="{{ __('Abbreviation') }}"
                                                >
                                            </div>
                                            <div class="catalog-manage-cell catalog-manage-meta">
                                                {{ number_format($unit->products_count) }}
                                            </div>
                                            <div class="catalog-manage-cell">
                                                <select name="is_active" class="ui-input" required aria-label="{{ __('Status') }}">
                                                    <option value="1" @selected($unit->is_active)>{{ __('Active') }}</option>
                                                    <option value="0" @selected(! $unit->is_active)>{{ __('Inactive') }}</option>
                                                </select>
                                            </div>
                                            <div class="catalog-manage-cell catalog-manage-row-actions">
                                                <x-button type="submit" size="sm" variant="secondary">{{ __('Update') }}</x-button>
                                                <button
                                                    type="submit"
                                                    form="delete-unit-{{ $unit->id }}"
                                                    class="catalog-manage-delete"
                                                    onclick="return confirm(@js(__('Delete this unit?')))"
                                                >{{ __('Delete') }}</button>
                                            </div>
                                        </form>
                                        <form id="delete-unit-{{ $unit->id }}" method="POST" action="{{ route('product-units.destroy', $unit) }}" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-ink-muted">{{ __('No units yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($units->hasPages())
                    <div class="border-t border-[#e4ebe6] px-3 py-2.5">
                        {{ $units->links() }}
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
