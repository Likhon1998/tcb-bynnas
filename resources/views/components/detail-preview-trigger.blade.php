@props([
    'url',
    'title' => '',
    'subtitle' => '',
])

<button
    type="button"
    {{ $attributes->class(['table-action']) }}
    title="{{ __('View') }}"
    data-detail-preview
    data-url="{{ $url }}"
    data-title="{{ $title }}"
    data-subtitle="{{ $subtitle }}"
    data-loading="{{ __('Loading…') }}"
>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <x-icon name="eye" :size="14" />
    @endif
</button>
