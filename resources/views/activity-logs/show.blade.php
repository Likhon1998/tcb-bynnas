<x-layouts.app :title="__('Activity Detail')" :subtitle="__('Full audit payload')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-ink">{{ $log->action }}</h1>
                <p class="text-sm text-ink-muted">{{ $log->created_at?->format('d M Y H:i:s') }}</p>
            </div>
            <x-button href="{{ route('activity-logs.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <dl class="grid gap-4 md:grid-cols-2 text-sm">
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('User') }}</dt><dd class="mt-1 font-semibold">{{ $log->user?->name ?: __('System') }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Module') }}</dt><dd class="mt-1 font-semibold">{{ $log->module ?: '—' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Reference') }}</dt><dd class="mt-1 font-semibold">{{ $log->reference ?: '—' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Location') }}</dt><dd class="mt-1 font-semibold">{{ $log->location?->name ?: '—' }}</dd></div>
                <div class="md:col-span-2"><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('Description') }}</dt><dd class="mt-1 font-semibold">{{ $log->description ?: '—' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase text-ink-soft">{{ __('IP') }}</dt><dd class="mt-1 font-semibold">{{ $log->ip_address ?: '—' }}</dd></div>
            </dl>
        </x-card>

        @if (! empty($log->properties['old']) || ! empty($log->properties['new']))
            <div class="grid gap-4 md:grid-cols-2">
                <x-card>
                    <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Old values') }}</h2></x-slot:header>
                    <pre class="overflow-x-auto rounded-2xl bg-surface p-4 text-xs">{{ json_encode($log->properties['old'] ?? [], JSON_PRETTY_PRINT) }}</pre>
                </x-card>
                <x-card>
                    <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('New values') }}</h2></x-slot:header>
                    <pre class="overflow-x-auto rounded-2xl bg-surface p-4 text-xs">{{ json_encode($log->properties['new'] ?? [], JSON_PRETTY_PRINT) }}</pre>
                </x-card>
            </div>
        @elseif ($log->properties)
            <x-card>
                <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Properties') }}</h2></x-slot:header>
                <pre class="overflow-x-auto rounded-2xl bg-surface p-4 text-xs">{{ json_encode($log->properties, JSON_PRETTY_PRINT) }}</pre>
            </x-card>
        @endif
    </div>
</x-layouts.app>