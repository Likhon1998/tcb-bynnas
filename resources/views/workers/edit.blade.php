<x-layouts.app :title="__('Edit Worker')" :subtitle="__('Update worker profile')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Workers') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit') }} {{ $worker->name }}</h1>
            </div>
            <x-button href="{{ route('workers.show', $worker) }}" variant="secondary">{{ __('View') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('workers.update', $worker) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('workers._form', ['worker' => $worker, 'locations' => $locations])
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('workers.show', $worker) }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Update Worker') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    @if (auth()->user()?->hasPermission('locations.manage'))
        @include('locations._quick-modal')
    @endif
</x-layouts.app>