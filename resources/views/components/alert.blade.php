@props([
    'type' => 'info',
    'dismissible' => false,
])

@php
    $styles = [
        'info' => 'border-brand-200/80 bg-brand-50/90 text-brand-900',
        'success' => 'border-emerald-200/80 bg-emerald-50/90 text-emerald-900',
        'warning' => 'border-amber-200/80 bg-amber-50/90 text-amber-900',
        'danger' => 'border-rose-200/80 bg-rose-50/90 text-rose-900',
    ];

    $icons = [
        'info' => 'info',
        'success' => 'circle-check',
        'warning' => 'triangle-alert',
        'danger' => 'circle-alert',
    ];
@endphp

<div
    {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-[12px] font-medium backdrop-blur-sm ' . ($styles[$type] ?? $styles['info'])]) }}
    role="alert"
>
    <x-icon :name="$icons[$type] ?? 'info'" :size="15" class="mt-0.5" />
    <div class="min-w-0 flex-1">
        {{ $slot }}
    </div>
    @if ($dismissible)
        <button type="button" class="rounded-lg p-1 opacity-70 transition hover:opacity-100" onclick="this.closest('[role=alert]').remove()">
            <x-icon name="x" :size="14" />
        </button>
    @endif
</div>
