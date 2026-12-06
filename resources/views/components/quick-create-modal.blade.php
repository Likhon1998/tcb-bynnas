@props([
    'id',
    'title',
    'subtitle' => null,
])

<div
    id="{{ $id }}"
    class="ui-modal"
    hidden
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
>
    <div class="ui-modal-backdrop" data-modal-close="{{ $id }}"></div>

    <div class="ui-modal-panel" role="document">
        <div class="ui-modal-head">
            <div class="min-w-0">
                <h3 id="{{ $id }}-title" class="ui-modal-title">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="ui-modal-sub">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" class="ui-modal-close" data-modal-close="{{ $id }}" aria-label="{{ __('Close') }}">
                <x-icon name="x" :size="15" />
            </button>
        </div>

        <div class="ui-modal-body">
            {{ $slot }}
        </div>
    </div>
</div>
