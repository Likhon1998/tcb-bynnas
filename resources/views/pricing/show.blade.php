<x-layouts.app :title="__('Current Price')" :subtitle="__('Location price and change history')">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Current price') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ $price->product?->name }}</h1>
                <p class="mt-1 text-sm font-semibold text-ink-muted">{{ $price->location?->name }} · {{ $price->product?->sku }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('pricing.index') }}" variant="secondary">{{ __('All prices') }}</x-button>
                <x-button href="{{ route('pricing.edit', $price) }}" variant="secondary"><x-icon name="pencil" :size="16" /> {{ __('Update') }}</x-button>
                <form method="POST" action="{{ route('pricing.toggle-status', $price) }}">
                    @csrf @method('PATCH')
                    <x-button type="submit" :variant="$price->is_active ? 'danger' : 'primary'">
                        <x-icon name="power" :size="16" />
                        {{ $price->is_active ? __('Deactivate') : __('Activate') }}
                    </x-button>
                </form>
                <x-button href="{{ route('sales.create', ['location_id' => $price->location_id]) }}">{{ __('New sale') }}</x-button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card stat-card-mint"><p class="text-sm font-bold opacity-80">{{ __('Selling price') }}</p><p class="mt-2 text-xl font-bold">{{ number_format((float) $price->selling_price, 2) }}</p></div>
            <div class="stat-card stat-card-lavender"><p class="text-sm font-bold opacity-80">{{ __('Effective') }}</p><p class="mt-2 text-xl font-extrabold">{{ $price->effective_from?->translatedFormat('d M Y') ?: '—' }}</p></div>
            <div class="stat-card stat-card-coral"><p class="text-sm font-bold opacity-80">{{ __('Status') }}</p><p class="mt-2 text-xl font-extrabold">{{ $price->is_active ? __('Active') : __('Inactive') }}</p></div>
        </div>

        <x-card :padding="false">
            <x-slot:header>
                <div class="px-5 pt-1">
                    <h2 class="text-base font-extrabold text-ink">{{ __('Price history') }}</h2>
                    <p class="text-xs font-medium text-ink-muted">{{ __('Every change for this product at this location') }}</p>
                </div>
            </x-slot:header>
            <div class="overflow-x-auto table-stack">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <x-table.th>{{ __('Changed at') }}</x-table.th>
                            <x-table.th>{{ __('Old sell') }}</x-table.th>
                            <x-table.th>{{ __('New sell') }}</x-table.th>
                            <x-table.th>{{ __('Reason') }}</x-table.th>
                            <x-table.th>{{ __('By') }}</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr>
                                <x-table.td class="text-xs">{{ $row->changed_at?->translatedFormat('d M Y H:i') }}</x-table.td>
                                <x-table.td>{{ $row->old_selling_price !== null ? number_format((float) $row->old_selling_price, 2) : '—' }}</x-table.td>
                                <x-table.td class="font-bold">{{ $row->new_selling_price !== null ? number_format((float) $row->new_selling_price, 2) : '—' }}</x-table.td>
                                <x-table.td class="text-xs text-ink-muted">{{ $row->reason ? __($row->reason) : '—' }}</x-table.td>
                                <x-table.td class="text-xs">{{ $row->changer?->name ?: '—' }}</x-table.td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No history yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($history->hasPages())
                <div class="border-t border-sidebar-border px-5 py-4">{{ $history->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>