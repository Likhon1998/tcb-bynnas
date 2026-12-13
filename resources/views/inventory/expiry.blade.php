<x-layouts.app :title="__('Expiry tracking')" :subtitle="__('Lots with expiry dates at your locations')">
    <div class="page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Inventory') }}</p>
                <h1>{{ __('Expiry tracking') }}</h1>
                <p>{{ __('Admin sees every location. Managers only see their own location lots.') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('inventory.low-stock') }}" variant="secondary" size="sm">{{ __('Low stock') }}</x-button>
                <x-button href="{{ route('inventory.index') }}" variant="secondary" size="sm">{{ __('Inventory') }}</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('inventory.expiry') }}" class="filter-bar filter-bar-dense">
                <x-form.select name="location_id" class="!min-h-8">
                    <option value="">{{ __('All locations') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <x-form.select name="status" class="!min-h-8">
                    <option value="all" @selected($filters['status'] === 'all')>{{ __('All lots') }}</option>
                    <option value="expired" @selected($filters['status'] === 'expired')>{{ __('Expired') }}</option>
                    <option value="soon" @selected($filters['status'] === 'soon')>{{ __('Expiring soon') }}</option>
                    <option value="ok" @selected($filters['status'] === 'ok')>{{ __('OK') }}</option>
                </x-form.select>
            </form>
        </x-card>

        <x-card :padding="false">
            <div class="divide-y divide-[#e4ebe6] xl:hidden">
                @forelse ($lots as $lot)
                    <article class="space-y-2 px-3 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-extrabold text-ink">{{ $lot->product?->name }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-ink-muted">{{ $lot->product?->sku }} · {{ $lot->location?->name }}</p>
                            </div>
                            <span @class([
                                'status-pill shrink-0',
                                'status-pill-inactive' => $lot->isExpired() || $lot->isExpiringSoon(),
                                'status-pill-active' => ! $lot->isExpired() && ! $lot->isExpiringSoon(),
                            ])>{{ $lot->statusLabel() }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Expires') }}</p>
                                <p class="mt-0.5 text-[12px] font-bold text-ink">{{ $lot->expires_on?->translatedFormat('d M Y') }}</p>
                            </div>
                            <div class="rounded-lg border border-[#e4ebe6] bg-[#f9fcfa] px-2.5 py-1.5">
                                <p class="text-[9px] font-bold uppercase text-ink-soft">{{ __('Quantity') }}</p>
                                <div class="mt-0.5">
                                    <x-stock-qty :product="$lot->product" :quantity="$lot->quantity" class="!gap-0.5" />
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-ink-muted">{{ __('No expiry lots for this filter.') }}</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto xl:block">
                <x-table.index class="rounded-none border-0 shadow-none">
                    <x-slot:head>
                        <x-table.th>{{ __('Product') }}</x-table.th>
                        <x-table.th>{{ __('Location') }}</x-table.th>
                        <x-table.th>{{ __('Expires') }}</x-table.th>
                        <x-table.th>{{ __('Quantity') }}</x-table.th>
                        <x-table.th>{{ __('Status') }}</x-table.th>
                    </x-slot:head>
                    @forelse ($lots as $lot)
                        <tr>
                            <x-table.td>
                                <p class="font-bold text-ink">{{ $lot->product?->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $lot->product?->sku }}</p>
                            </x-table.td>
                            <x-table.td>{{ $lot->location?->name }}</x-table.td>
                            <x-table.td>{{ $lot->expires_on?->translatedFormat('d M Y') }}</x-table.td>
                            <x-table.td><x-stock-qty :product="$lot->product" :quantity="$lot->quantity" /></x-table.td>
                            <x-table.td>
                                <span @class([
                                    'status-pill',
                                    'status-pill-inactive' => $lot->isExpired() || $lot->isExpiringSoon(),
                                    'status-pill-active' => ! $lot->isExpired() && ! $lot->isExpiringSoon(),
                                ])>{{ $lot->statusLabel() }}</span>
                            </x-table.td>
                        </tr>
                    @empty
                        <tr>
                            <x-table.td colspan="5" class="text-ink-muted">{{ __('No expiry lots for this filter.') }}</x-table.td>
                        </tr>
                    @endforelse
                </x-table.index>
            </div>

            @if ($lots->hasPages())
                <div class="border-t border-[#e4ebe6] px-4 py-3">{{ $lots->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
