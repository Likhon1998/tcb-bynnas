<x-layouts.app :title="$log->actionLabel()" :subtitle="__('Full audit payload')">
    <div class="mx-auto max-w-3xl page-stack">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ $log->module ? __($log->module) : __('System') }}</p>
                <h1>{{ $log->actionLabel() }}</h1>
                <p>{{ $log->created_at?->translatedFormat('d M Y, g:i:s A') }} · {{ $log->user?->name ?: __('System') }}</p>
            </div>
            <div class="page-toolbar-actions">
                <x-button href="{{ route('activity-logs.index') }}" variant="secondary" size="sm">{{ __('Back') }}</x-button>
            </div>
        </div>

        <x-card>
            <dl class="detail-preview-grid !p-0">
                <div>
                    <dt>{{ __('User') }}</dt>
                    <dd>{{ $log->user?->name ?: __('System') }}</dd>
                </div>
                <div>
                    <dt>{{ __('Module') }}</dt>
                    <dd>{{ $log->module ? __($log->module) : '—' }}</dd>
                </div>
                <div>
                    <dt>{{ __('Reference') }}</dt>
                    <dd>{{ $log->reference ?: '—' }}</dd>
                </div>
                <div>
                    <dt>{{ __('Location') }}</dt>
                    <dd>{{ $log->location?->name ?: '—' }}</dd>
                </div>
                <div>
                    <dt>{{ __('IP') }}</dt>
                    <dd>{{ $log->ip_address ?: '—' }}</dd>
                </div>
                <div>
                    <dt>{{ __('Description') }}</dt>
                    <dd>{{ $log->displayDescription() }}</dd>
                </div>
            </dl>
        </x-card>

        @php
            $old = $log->properties['old'] ?? null;
            $new = $log->properties['new'] ?? null;
            $meta = collect($log->properties ?? [])
                ->reject(fn ($value, $key) => in_array((string) $key, ['old', 'new'], true))
                ->all();
        @endphp

        @if ($meta !== [])
            <x-card>
                <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Details') }}</h2></x-slot:header>
                <x-detail-props :items="$meta" />
            </x-card>
        @endif

        @if (! empty($old) || ! empty($new))
            <div class="grid gap-4 md:grid-cols-2">
                <x-card>
                    <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('Old values') }}</h2></x-slot:header>
                    <x-detail-props :items="$old ?? []" />
                </x-card>
                <x-card>
                    <x-slot:header><h2 class="text-base font-extrabold text-ink">{{ __('New values') }}</h2></x-slot:header>
                    <x-detail-props :items="$new ?? []" />
                </x-card>
            </div>
        @endif
    </div>
</x-layouts.app>
