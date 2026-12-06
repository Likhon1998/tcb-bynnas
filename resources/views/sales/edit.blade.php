<x-layouts.app :title="$sale->reference_number" :subtitle="__('Posted edits reverse then repost stock')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Sales') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit') }} {{ $sale->reference_number }}</h1>
            </div>
            <x-button href="{{ route('sales.show', $sale) }}" variant="secondary">{{ __('View') }}</x-button>
        </div>

        @if ($sale->inventoryHasBeenPosted())
            <x-alert type="warning">
                {{ __('This transaction was already posted. Saving will reverse the previous stock movement, apply your corrections, then post inventory again.') }}
            </x-alert>
        @endif

        <x-card>
            <form method="POST" action="{{ route('sales.update', $sale) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('sales._form')
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('sales.show', $sale) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Update') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>