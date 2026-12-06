@props([
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'glass-panel']) }}>
    @isset($header)
        <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2">
            {{ $header }}
        </div>
    @endisset

    <div @class(['px-2.5 py-2' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-slate-100 px-3 py-2">
            {{ $footer }}
        </div>
    @endisset
</div>
