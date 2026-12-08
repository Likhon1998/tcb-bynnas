<header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
    <div class="flex min-h-11 items-center justify-between gap-2 px-3 py-1.5 sm:px-4 lg:px-5">
        <div class="flex min-w-0 flex-1 items-center gap-2.5">
            <button
                id="sidebar-toggle"
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-slate-200 bg-white p-2.5 text-ink-muted shadow-sm transition hover:text-ink lg:min-h-0 lg:min-w-0 lg:rounded-lg lg:p-1.5"
                aria-label="{{ __('Open sidebar') }}"
                aria-controls="app-sidebar"
                aria-expanded="false"
            >
                <x-icon name="menu" :size="18" />
            </button>

            <div class="relative hidden max-w-sm flex-1 md:block">
                <x-icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-soft" />
                <input
                    type="search"
                    placeholder="{{ __('Search...') }}"
                    class="block w-full rounded-xl border border-slate-200 bg-white py-1.5 pl-9 pr-3 text-[13px] font-medium text-ink shadow-sm placeholder:text-ink-soft focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-300/30"
                    disabled
                    title="{{ __('Search will be available after modules are connected') }}"
                >
            </div>

            <div class="min-w-0 md:hidden">
                <p class="truncate text-[15px] font-bold text-ink">{{ $pageTitle ?? __('Dashboard') }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <div
                class="topbar-live hidden items-center gap-2.5 rounded-2xl border border-slate-200 bg-white px-3 py-1.5 shadow-sm sm:flex"
                data-live-clock
                data-timezone="{{ \App\Models\Setting::getValue('timezone', config('app.timezone')) }}"
                data-locale="{{ str_replace('_', '-', app()->getLocale()) }}"
                title="{{ __('Live local time') }}"
            >
                <span class="topbar-live-pulse" aria-hidden="true"></span>
                <div class="min-w-0 leading-tight">
                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-ink-soft">{{ __('Live') }}</p>
                    <p class="text-[13px] font-bold tabular-nums text-ink">
                        <span data-live-date>{{ now()->translatedFormat('d M Y') }}</span>
                        <span class="mx-1 font-semibold text-ink-soft">·</span>
                        <span data-live-time>{{ now()->format('g:i:s A') }}</span>
                    </p>
                </div>
            </div>

            <div class="relative">
                <button
                    type="button"
                    class="relative inline-flex rounded-2xl border border-slate-200 bg-white p-2.5 text-ink-muted shadow-sm transition hover:text-ink"
                    data-dropdown-toggle="notifications-menu"
                    aria-label="{{ __('Notifications') }}"
                >
                    <x-icon name="bell" :size="16" />
                    <span class="absolute right-2 top-2 size-2 rounded-full bg-[#e11d2e] ring-2 ring-white"></span>
                </button>

                <div
                    id="notifications-menu"
                    data-dropdown-menu
                    class="absolute right-0 z-30 mt-2 hidden w-72 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_16px_40px_rgba(15,23,42,0.12)]"
                >
                    <div class="border-b border-slate-100 px-3.5 py-2.5">
                        <p class="text-[14px] font-bold text-ink">{{ __('Notifications') }}</p>
                        <p class="text-[13px] text-ink-muted">{{ __('No system notifications yet') }}</p>
                    </div>
                    <div class="px-3.5 py-6 text-center">
                        <x-icon name="inbox" :size="20" class="mx-auto text-ink-muted" />
                        <p class="mt-2 text-[13px] text-ink-muted">{{ __('Activity alerts will appear here once modules are connected.') }}</p>
                    </div>
                </div>
            </div>

            <div class="relative">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-2.5 shadow-sm transition hover:bg-slate-50"
                    data-dropdown-toggle="profile-menu"
                >
                    <span class="flex size-8 items-center justify-center rounded-full bg-gradient-to-br from-[#0d6b32] to-[#00471b] text-[12px] font-bold text-white ring-2 ring-[#e11d2e]/65">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <span class="hidden min-w-0 text-left sm:block">
                        <span class="block max-w-[120px] truncate text-[13px] font-bold text-ink">{{ auth()->user()->name }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="13" class="hidden text-ink-muted sm:block" />
                </button>

                <div
                    id="profile-menu"
                    data-dropdown-menu
                    class="absolute right-0 z-30 mt-2 hidden w-52 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_16px_40px_rgba(15,23,42,0.12)]"
                >
                    <div class="border-b border-slate-100 px-3.5 py-2.5 sm:hidden">
                        <p class="truncate text-[14px] font-bold text-ink">{{ auth()->user()->name }}</p>
                        <p class="truncate text-[13px] text-ink-muted">{{ auth()->user()->email }}</p>
                    </div>
                    <div class="p-1.5">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-2.5 py-2.5 text-[14px] font-semibold text-rose-600 transition hover:bg-rose-50">
                                <x-icon name="log-out" :size="15" />
                                {{ __('Sign out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
