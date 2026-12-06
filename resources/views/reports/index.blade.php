<x-layouts.app :title="__('Reports')" :subtitle="__('Operational reporting across all locations')">
    <div class="page-stack">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Insights') }}</p>
            <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Reports') }}</h1>
            <p class="mt-1 max-w-3xl text-sm font-medium text-ink-muted">
                {{ __('Every report reads live inventory and operations data. No profit or loss is calculated.') }}
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($catalog as $item)
                <a href="{{ route('reports.show', $item['type']->value) }}" class="rounded-3xl border border-sidebar-border bg-white p-5 transition hover:border-brand-300 hover:shadow-sm">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-accent-mint text-accent-mint-ink">
                        <x-icon :name="$item['icon']" :size="18" />
                    </span>
                    <h2 class="mt-4 text-base font-extrabold text-ink">{{ $item['label'] }}</h2>
                    <p class="mt-1 text-sm font-medium text-ink-muted">{{ $item['description'] }}</p>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts.app>