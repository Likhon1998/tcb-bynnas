<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Lines') }}</p>
            <p>{{ number_format($transfer->items->count()) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Total qty') }}</p>
            <p>{{ number_format((float) $transfer->items->sum('quantity'), 3) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Status') }}</p>
            <p>{{ $transfer->status->label() }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $transfer->reference_number }}</h4>
            <p>{{ $transfer->fromLocation?->name }} → {{ $transfer->toLocation?->name }}</p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Transfer date') }}</dt>
                <dd>{{ $transfer->transfer_date?->translatedFormat('d M Y') ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Completed') }}</dt>
                <dd>{{ $transfer->completed_at?->translatedFormat('d M Y, g:i A') ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Created by') }}</dt>
                <dd>{{ $transfer->creator?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Notes') }}</dt>
                <dd>{{ $transfer->notes ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Products') }}</h4>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Product') }}</x-table.th>
                        <x-table.th>{{ __('Quantity') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transfer->items as $item)
                        <tr>
                            <x-table.td class="font-semibold">{{ $item->product?->name }}</x-table.td>
                            <x-table.td>{{ number_format((float) $item->quantity, 3) }}</x-table.td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-primary" href="{{ route('stock-transfers.show', $transfer) }}">{{ __('Open full page') }}</a>
    </div>
</div>