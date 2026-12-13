@props([
    'icon' => 'inbox',
    'title',
    'copy' => null,
    'href' => null,
    'action' => null,
])

<div {{ $attributes->merge(['class' => 'page-empty']) }}>
    <div class="page-empty-icon" aria-hidden="true">
        <x-icon :name="$icon" :size="28" />
    </div>
    <p class="page-empty-title">{{ $title }}</p>
    @if ($copy)
        <p class="page-empty-copy">{{ $copy }}</p>
    @endif
    @if ($href && $action)
        <x-button :href="$href" class="page-empty-cta">
            <x-icon name="plus" :size="14" />
            {{ $action }}
        </x-button>
    @elseif ($slot->isNotEmpty())
        <div class="page-empty-cta">
            {{ $slot }}
        </div>
    @endif
</div>
