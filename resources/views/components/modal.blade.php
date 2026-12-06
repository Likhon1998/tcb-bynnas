@props([
    'id',
    'title' => null,
    'maxWidth' => 'max-w-lg',
])

<div
    id="{{ $id }}"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
>
    <div class="absolute inset-0 bg-slate-900/50" data-modal-close="{{ $id }}"></div>

    <div class="relative w-full {{ $maxWidth }} rounded-2xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                @if ($title)
                    <h2 id="{{ $id }}-title" class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                @endif
                @isset($subtitle)
                    <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                @endisset
            </div>
            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" data-modal-close="{{ $id }}">
                <x-icon name="x" :size="18" />
            </button>
        </div>

        <div class="px-5 py-5">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-4">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
