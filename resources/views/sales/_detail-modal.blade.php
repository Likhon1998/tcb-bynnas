<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Lines') }}</p>
            <p>{{ number_format($sale->items->count()) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Qty out') }}</p>
            <p>{{ number_format((float) $sale->items->sum('quantity'), 3) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Total') }}</p>
            <p>{{ number_format((float) $sale->total_amount, 2) }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $sale->reference_number }}</h4>
            <p>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $sale->status->badgeClasses() }}">{{ $sale->status->label() }}</span>
                · {{ $sale->transaction_type->label() }}
                · {{ $sale->location?->name }} · {{ $sale->sale_date?->translatedFormat('d M Y') }}
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Responsible') }}</dt>
                <dd>{{ $sale->responsible_employee ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Created by') }}</dt>
                <dd>{{ $sale->creator?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Confirmed by') }}</dt>
                <dd>{{ $sale->confirmer?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Posted at') }}</dt>
                <dd>{{ $sale->inventory_posted_at?->translatedFormat('d M Y, g:i A') ?: __('Not posted') }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Line items') }}</h4>
            <p>{{ __('Historical unit prices saved on each line') }}</p>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Product') }}</x-table.th>
                        <x-table.th>{{ __('Qty') }}</x-table.th>
                        <x-table.th>{{ __('Unit price') }}</x-table.th>
                        <x-table.th>{{ __('Total') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items->take(12) as $item)
                        <tr>
                            <x-table.td>
                                <p class="font-bold">{{ $item->product?->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $item->product?->sku }}</p>
                            </x-table.td>
                            <x-table.td>{{ $item->product?->formatStockBreakdown($item->quantity) ?: \App\Support\QuantityMeasure::formatPlain($item->quantity) }}</x-table.td>
                            <x-table.td class="font-extrabold">{{ number_format((float) $item->unit_price, 2) }}</x-table.td>
                            <x-table.td>{{ number_format((float) $item->line_total, 2) }}</x-table.td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($sale->notes)
            <p class="mt-3 text-xs text-ink-muted"><span class="font-bold uppercase text-ink-soft">{{ __('Notes') }}:</span> {{ $sale->notes }}</p>
        @endif
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-secondary" href="{{ route('sales.print', $sale) }}" target="_blank">{{ __('Print') }}</a>
        @if ($sale->status !== \App\Enums\SaleStatus::Cancelled)
            <a class="detail-preview-btn is-secondary" href="{{ route('sales.edit', $sale) }}">{{ __('Edit') }}</a>
        @endif
        <a class="detail-preview-btn is-primary" href="{{ route('sales.show', $sale) }}">{{ __('Open full page') }}</a>
    </div>
</div>