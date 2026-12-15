<x-layouts.app :title="__('Add Worker')" :subtitle="__('Create a worker profile for attendance and shipments')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Workers') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Add Worker') }}</h1>
            </div>
            <x-button href="{{ route('workers.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('workers.store') }}" class="space-y-2.5">
                @csrf
                @include('workers._form', ['locations' => $locations])
                <div class="form-actions">
                    <x-button href="{{ route('workers.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Save Worker') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    @if (auth()->user()?->hasPermission('locations.manage'))
        @include('locations._quick-modal')
    @endif
</x-layouts.app>