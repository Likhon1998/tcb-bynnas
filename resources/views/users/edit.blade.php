<x-layouts.app :title="__('Edit User')" :subtitle="__('Update role, location and access')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-lg font-bold text-ink">{{ __('Edit') }} {{ $user->name }}</h1>
            <x-button href="{{ route('users.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>
        <x-card>
            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                @include('users._form')
                <div class="flex justify-end gap-2">
                    <x-button href="{{ route('users.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Save changes') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>

    @if (auth()->user()?->hasPermission('locations.manage'))
        @include('locations._quick-modal')
    @endif
</x-layouts.app>