<x-layouts.app :title="__('Add User')" :subtitle="__('Create an account with role and location scope')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-lg font-bold text-ink">{{ __('Add user') }}</h1>
            <x-button href="{{ route('users.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-2.5">
                @csrf
                @include('users._form')
                <div class="flex justify-end gap-2">
                    <x-button href="{{ route('users.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Create user') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    @if (auth()->user()?->hasPermission('locations.manage'))
        @include('locations._quick-modal')
    @endif
</x-layouts.app>