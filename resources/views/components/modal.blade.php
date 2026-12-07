@props([
    'id',
    'title' => null,
    'maxWidth' => null,
])

<div
    id="{{ $id }}"
    class="ui-modal"
    hidden
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="{{ $id }}-title"
>
    <div class="ui-modal-backdrop" data-modal-close="{{ $id }}"></div>

    <div class="ui-modal-panel {{ $maxWidth ? '' : '' }}" role="document" @if ($maxWidth) style="width: min(100%, {{ str_contains($maxWidth, 'rem') || str_contains($maxWidth, 'px') ? $maxWidth : '26rem' }});" @endif>
        <div class="ui-modal-head">
            <div class="min-w-0">
                @if ($title)
                    <h3 id="{{ $id }}-title" class="ui-modal-title">{{ $title }}</h3>
                @endif
                @isset($subtitle)
                    <p class="ui-modal-sub">{{ $subtitle }}</p>
                @endisset
            </div>
            <button type="button" class="ui-modal-close" data-modal-close="{{ $id }}" aria-label="{{ __('Close') }}">
                <x-icon name="x" :size="15" />
            </button>
        </div>

        <div class="ui-modal-body">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-[#e7eee9] px-4 py-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
