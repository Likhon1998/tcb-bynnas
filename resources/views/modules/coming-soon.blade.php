<x-layouts.app :title="$module" :subtitle="__('This module is registered but not implemented yet')">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="py-8 text-center">
                <div class="mx-auto mb-4 flex size-16 items-center justify-center rounded-[1.25rem] bg-accent-mint text-accent-mint-ink">
                    <x-icon :name="$icon" :size="28" />
                </div>
                <h1 class="text-lg font-bold tracking-tight text-ink">{{ $module }}</h1>
                <p class="mx-auto mt-2 max-w-md text-sm font-medium leading-relaxed text-ink-muted">
                    {{ __('This screen is a route placeholder only. No mock data or unfinished business logic is presented as a working feature.') }}
                </p>

                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                    <x-button href="{{ route('dashboard') }}" variant="primary">
                        <x-icon name="layout-dashboard" :size="16" />
                        {{ __('Back to dashboard') }}
                    </x-button>
                    <x-button href="{{ url()->previous() }}" variant="secondary">
                        {{ __('Go back') }}
                    </x-button>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>