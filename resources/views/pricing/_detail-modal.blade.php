<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Selling price') }}</p>
            <p>{{ number_format((float) $price->selling_price, 2) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Effective') }}</p>
            <p>{{ $price->effective_from?->translatedFormat('d M Y') ?: '—' }}</p>
        </div>
        <div class="stat-card stat-card-coral">
            <p>{{ __('Status') }}</p>
            <p>{{ $price->is_active ? __('Active') : __('Inactive') }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $price->product?->name }}</h4>
            <p>{{ $price->location?->name }} · {{ $price->product?->sku }}</p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Cost price') }}</dt>
                <dd>{{ $price->cost_price !== null ? number_format((float) $price->cost_price, 2) : '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Unit') }}</dt>
                <dd>{{ $price->product?->unit?->abbreviation ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Price history') }}</h4>
            <p>{{ __('Recent changes at this location') }}</p>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Changed') }}</x-table.th>
                        <x-table.th>{{ __('Old') }}</x-table.th>
                        <x-table.th>{{ __('New') }}</x-table.th>
                        <x-table.th>{{ __('By') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $row)
                        <tr>
                            <x-table.td class="text-xs">{{ $row->changed_at?->translatedFormat('d M Y, g:i A') }}</x-table.td>
                            <x-table.td>{{ $row->old_selling_price !== null ? number_format((float) $row->old_selling_price, 2) : '—' }}</x-table.td>
                            <x-table.td class="font-bold">{{ $row->new_selling_price !== null ? number_format((float) $row->new_selling_price, 2) : '—' }}</x-table.td>
                            <x-table.td class="text-xs">{{ $row->changer?->name ?: '—' }}</x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-ink-muted">{{ __('No history yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-secondary" href="{{ route('pricing.edit', $price) }}">{{ __('Update') }}</a>
        <a class="detail-preview-btn is-primary" href="{{ route('pricing.show', $price) }}">{{ __('Open full page') }}</a>
    </div>
</div>