@php
    $navGroups = config('navigation', []);
@endphp

<aside
    id="app-sidebar"
    class="app-sidebar"
    aria-label="{{ __('Main Menu') }}"
>
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="sidebar-brand-link" aria-label="BYNNAS TCB Business Manager">
            <img
                src="{{ asset('images/bynnas-tcb-mark.svg') }}"
                alt=""
                class="sidebar-brand-mark"
                width="40"
                height="40"
                decoding="async"
            >
            <span class="sidebar-brand-copy">
                <span class="sidebar-brand-name">
                    <span class="text-white">BYNNAS</span>
                    <span class="text-[#e11d2e]"> TCB</span>
                </span>
                <span class="sidebar-brand-tag">{{ __('Business Manager') }}</span>
            </span>
        </a>

        <button
            id="sidebar-close"
            type="button"
            class="sidebar-close-btn"
            aria-label="{{ __('Close sidebar') }}"
        >
            <x-icon name="x" :size="15" />
        </button>
    </div>

    <nav class="sidebar-nav" data-sidebar-accordion>
        @foreach ($navGroups as $groupIndex => $group)
            @php
                $visibleItems = collect($group['items'] ?? [])->filter(function ($item) {
                    $permission = $item['permission'] ?? null;

                    return ! $permission || auth()->user()?->hasPermission($permission);
                })->values();

                $navItemIsActive = static function (array $item): bool {
                    $patterns = $item['match'] ?? [
                        $item['route'],
                        str_replace('.index', '.*', $item['route']),
                    ];

                    return collect($patterns)->contains(
                        fn (string $pattern) => request()->routeIs($pattern)
                    );
                };

                $sectionOpen = $visibleItems->contains(
                    fn (array $item) => $navItemIsActive($item)
                );

                $panelId = 'sidebar-section-'.$groupIndex;
            @endphp

            @continue($visibleItems->isEmpty())

            <section
                class="sidebar-section {{ $sectionOpen ? 'is-open' : '' }}"
                data-sidebar-section
                data-section-key="{{ \Illuminate\Support\Str::slug($group['group']) }}"
            >
                <button
                    type="button"
                    class="sidebar-section-head"
                    data-sidebar-toggle
                    aria-expanded="{{ $sectionOpen ? 'true' : 'false' }}"
                    aria-controls="{{ $panelId }}"
                >
                    @if (! empty($group['icon']))
                        <span class="sidebar-section-icon" aria-hidden="true">
                            <x-icon :name="$group['icon']" :size="13" />
                        </span>
                    @endif
                    <span class="sidebar-section-title">{{ __($group['group']) }}</span>
                    <span class="sidebar-section-caret" aria-hidden="true">
                        <x-icon name="chevron-down" :size="14" />
                    </span>
                </button>

                <div
                    id="{{ $panelId }}"
                    class="sidebar-section-items"
                    role="group"
                    aria-label="{{ __($group['group']) }}"
                    @unless ($sectionOpen) hidden @endunless
                >
                    @foreach ($visibleItems as $item)
                        @php
                            $active = $navItemIsActive($item);
                        @endphp

                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'sidebar-link',
                                'nav-active-dark' => $active,
                            ])
                        >
                            <span @class(['sidebar-link-icon', 'is-active' => $active]) aria-hidden="true">
                                <x-icon :name="$item['icon']" :size="15" />
                            </span>
                            <span class="sidebar-link-label">{{ __($item['label']) }}</span>
                            @unless ($item['ready'] ?? false)
                                <span @class([
                                    'sidebar-soon',
                                    'is-active' => $active,
                                ])>{{ __('Soon') }}</span>
                            @endunless
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </nav>
</aside>
