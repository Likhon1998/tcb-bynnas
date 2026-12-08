@props([
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'glass-panel']) }}>
    @isset($header)
        <div class="flex items-center justify-between gap-2 border-b border-[#e7ece8] px-4 py-3">
            {{ $header }}
        </div>
    @endisset

    <div @class(['px-4 py-3' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-[#e7ece8] px-4 py-3">
            {{ $footer }}
        </div>
    @endisset
</div>
