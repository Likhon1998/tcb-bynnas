<x-layouts.app :title="__('Reports')" :subtitle="__('Operational reporting across all locations')">
    <div class="page-stack report-suite">
        <div class="page-toolbar">
            <div class="page-toolbar-copy min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-ink-soft">{{ __('Insights') }}</p>
                <h1>{{ __('Reports') }}</h1>
                <p>{{ __('Pick a report to see sales, stock, workers or shipments for any period.') }}</p>
            </div>
        </div>

        <div class="report-catalog">
            @foreach ($catalog as $item)
                <a href="{{ route('reports.show', $item['type']->value) }}" class="report-catalog-card">
                    <span class="report-catalog-icon" aria-hidden="true">
                        <x-icon :name="$item['icon']" :size="18" />
                    </span>
                    <div class="report-catalog-copy">
                        <h2>{{ $item['label'] }}</h2>
                        <p>{{ $item['description'] }}</p>
                    </div>
                    <span class="report-catalog-open" aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts.app>
