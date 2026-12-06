<div class="detail-preview">
    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ $log->action }}</h4>
            <p>{{ $log->created_at?->format('d M Y H:i:s') }}</p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('User') }}</dt>
                <dd>{{ $log->user?->name ?: __('System') }}</dd>
            </div>
            <div>
                <dt>{{ __('Module') }}</dt>
                <dd>{{ $log->module ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Reference') }}</dt>
                <dd>{{ $log->reference ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Location') }}</dt>
                <dd>{{ $log->location?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('IP') }}</dt>
                <dd>{{ $log->ip_address ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('Description') }}</dt>
                <dd>{{ $log->description ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    @if (! empty($log->properties['old']) || ! empty($log->properties['new']))
        <div class="detail-preview-panel">
            <div class="detail-preview-panel-head">
                <h4>{{ __('Changes') }}</h4>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase text-ink-soft">{{ __('Old') }}</p>
                    <pre class="mt-1 max-h-40 overflow-auto rounded-xl bg-surface p-3 text-[10px]">{{ json_encode($log->properties['old'] ?? [], JSON_PRETTY_PRINT) }}</pre>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase text-ink-soft">{{ __('New') }}</p>
                    <pre class="mt-1 max-h-40 overflow-auto rounded-xl bg-surface p-3 text-[10px]">{{ json_encode($log->properties['new'] ?? [], JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        </div>
    @elseif ($log->properties)
        <div class="detail-preview-panel">
            <div class="detail-preview-panel-head">
                <h4>{{ __('Properties') }}</h4>
            </div>
            <pre class="max-h-48 overflow-auto rounded-xl bg-surface p-3 text-[10px]">{{ json_encode($log->properties, JSON_PRETTY_PRINT) }}</pre>
        </div>
    @endif

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-primary" href="{{ route('activity-logs.show', $log) }}">{{ __('Full details') }}</a>
    </div>
</div>