<div class="detail-preview">
    <div class="detail-preview-stats">
        <div class="stat-card stat-card-mint">
            <p>{{ __('Workers') }}</p>
            <p>{{ number_format($location->workers_count) }}</p>
        </div>
        <div class="stat-card stat-card-lime">
            <p>{{ __('Inventory items') }}</p>
            <p>{{ number_format($location->inventories_count) }}</p>
        </div>
        <div class="stat-card stat-card-coral">
            <p>{{ __('Shipments') }}</p>
            <p>{{ number_format($location->shipments_count) }}</p>
        </div>
        <div class="stat-card stat-card-lavender">
            <p>{{ __('Sales') }}</p>
            <p>{{ number_format($location->sales_count) }}</p>
        </div>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $location->name }}</h4>
            <p>
                {{ $location->code }}
                @if ($location->is_active)
                    · {{ __('Active') }}
                @else
                    · {{ __('Inactive') }}
                @endif
            </p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('Contact') }}</dt>
                <dd>{{ $location->contact_person ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Phone') }}</dt>
                <dd>{{ $location->contact_number ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Address') }}</dt>
                <dd>{{ $location->fullAddress() ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Local prices') }}</dt>
                <dd>{{ __(':count products', ['count' => number_format($location->product_prices_count)]) }}</dd>
            </div>
        </dl>
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Workers') }}</h4>
        </div>
        <div class="overflow-x-auto table-stack">
            <table class="ui-table">
                <thead>
                    <tr>
                        <x-table.th>{{ __('Name') }}</x-table.th>
                        <x-table.th>{{ __('Position') }}</x-table.th>
                        <x-table.th>{{ __('Status') }}</x-table.th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($workers as $worker)
                        <tr>
                            <x-table.td class="font-bold">{{ $worker->name }}</x-table.td>
                            <x-table.td>{{ $worker->position ?: '—' }}</x-table.td>
                            <x-table.td>
                                @if ($worker->is_active)
                                    <span class="rounded-full bg-accent-mint px-2 py-0.5 text-[10px] font-bold text-accent-mint-ink">{{ __('Active') }}</span>
                                @else
                                    <span class="rounded-full bg-accent-coral px-2 py-0.5 text-[10px] font-bold text-accent-coral-ink">{{ __('Inactive') }}</span>
                                @endif
                            </x-table.td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-ink-muted">{{ __('No workers.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-secondary" href="{{ route('locations.edit', $location) }}">{{ __('Edit') }}</a>
        <a class="detail-preview-btn is-primary" href="{{ route('locations.show', $location) }}">{{ __('Full details') }}</a>
    </div>
</div>