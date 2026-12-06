<x-layouts.app :title="__('Transfer Detail')" :subtitle="$transfer->reference_number">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ $transfer->status->label() }}</p>
                <h1 class="mt-1 text-lg font-bold text-ink">{{ $transfer->reference_number }}</h1>
                <p class="mt-1 text-sm text-ink-muted">{{ $transfer->fromLocation?->name }} → {{ $transfer->toLocation?->name }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button href="{{ route('stock-transfers.index') }}" variant="secondary">{{ __('All transfers') }}</x-button>
                @if ($transfer->status->value === 'in_transit' && auth()->user()->can('receive', $transfer))
                    <form method="POST" action="{{ route('stock-transfers.receive', $transfer) }}">@csrf
                        <x-button type="submit">{{ __('Receive at destination') }}</x-button>
                    </form>
                @endif
            </div>
        </div>

        @error('receive')
            <x-alert type="danger">{{ $message }}</x-alert>
        @enderror

        <x-card :padding="false">
            <x-table.index class="rounded-none border-0 shadow-none">
                <x-slot:head>
                    <x-table.th>{{ __('Product') }}</x-table.th>
                    <x-table.th>{{ __('Quantity') }}</x-table.th>
                </x-slot:head>
                @foreach ($transfer->items as $item)
                    <tr>
                        <x-table.td class="font-semibold">{{ $item->product?->name }}</x-table.td>
                        <x-table.td>{{ number_format((float) $item->quantity, 3) }}</x-table.td>
                    </tr>
                @endforeach
            </x-table.index>
        </x-card>
    </div>
</x-layouts.app>