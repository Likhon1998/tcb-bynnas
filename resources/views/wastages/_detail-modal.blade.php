<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Lines') }}</p>
            <p>{{ number_format($wastage->items->count()) }}</p>
        </div>
        <div class="stat-card stat-card-coral">
            <p>{{ __('Qty wasted') }}</p>
            <p>{{ number_format((float) $wastage->items->sum('quantity'), 3) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Reason') }}</p>
            <p>{{ $wastage->reason->label() }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $wastage->reference_number }}</h4>
            <p>{{ $wastage->location?->name }} · {{ $wastage->wastage_date?->translatedFormat('d M Y') }}</p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Created by') }}</dt>
                <dd>{{ $wastage->creator?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Notes') }}</dt>
                <dd>{{ $wastage->notes ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Wastage evidence') }}</h4>
        </div>
        @include('wastages._evidence-gallery', ['compact' => true])
        <div class="mt-2">
            <x-button href="{{ route('wastages.show', $wastage) }}" variant="secondary" size="sm">{{ __('Add evidence') }}</x-button>
        </div>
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
                        <x-table.th>{{ __('Before') }}</x-table.th>
                        <x-table.th>{{ __('Wasted') }}</x-table.th>
                        <x-table.th>{{ __('After') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($wastage->items as $item)
                        <tr>
                            <x-table.td class="font-semibold">{{ $item->product?->name }}</x-table.td>
                            <x-table.td>{{ number_format((float) $item->quantity_before, 3) }}</x-table.td>
                            <x-table.td class="font-bold">{{ number_format((float) $item->quantity, 3) }}</x-table.td>
                            <x-table.td>{{ number_format((float) $item->quantity_after, 3) }}</x-table.td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
