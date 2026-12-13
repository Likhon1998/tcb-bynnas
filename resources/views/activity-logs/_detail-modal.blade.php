@php
    $when = $log->created_at?->translatedFormat('d M Y, g:i:s A');
    $old = $log->properties['old'] ?? null;
    $new = $log->properties['new'] ?? null;
    $meta = collect($log->properties ?? [])
        ->reject(fn ($value, $key) => in_array((string) $key, ['old', 'new'], true))
        ->all();
@endphp

<div class="detail-preview">
    <div class="detail-preview-hero">
        <div>
            <p class="detail-preview-kicker">{{ $log->module ? __($log->module) : __('System') }}</p>
            <h4>{{ $log->actionLabel() }}</h4>
            <p>{{ $when }} · {{ $log->user?->name ?: __('System') }}</p>
        </div>
        @if ($log->reference)
            <span class="detail-preview-chip">{{ $log->reference }}</span>
        @endif
    </div>

    <div class="detail-preview-panel">
        <div class="detail-preview-panel-head">
            <h4>{{ __('Summary') }}</h4>
            <p>{{ $log->description ? $log->displayDescription() : __('Activity details from the live audit trail') }}</p>
        </div>
        <dl class="detail-preview-grid">
            <div>
                <dt>{{ __('User') }}</dt>
                <dd>{{ $log->user?->name ?: __('System') }}</dd>
            </div>
            <div>
                <dt>{{ __('Module') }}</dt>
                <dd>{{ $log->module ? __($log->module) : '—' }}</dd>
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
                <dt>{{ __('When') }}</dt>
                <dd>{{ $when ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    @if ($meta !== [])
        <div class="detail-preview-panel">
            <div class="detail-preview-panel-head">
                <h4>{{ __('Details') }}</h4>
            </div>
            <div class="detail-preview-panel-body">
                <x-detail-props :items="$meta" />
            </div>
        </div>
    @endif

    @if (! empty($old) || ! empty($new))
        <div class="detail-preview-panel">
            <div class="detail-preview-panel-head">
                <h4>{{ __('Changes') }}</h4>
            </div>
            <div class="detail-preview-panel-body detail-preview-changes">
                <div>
                    <p class="detail-preview-change-label">{{ __('Old') }}</p>
                    <x-detail-props :items="$old ?? []" />
                </div>
                <div>
                    <p class="detail-preview-change-label">{{ __('New') }}</p>
                    <x-detail-props :items="$new ?? []" />
                </div>
            </div>
        </div>
    @endif

    <div class="detail-preview-actions">
        <a class="detail-preview-btn is-primary" href="{{ route('activity-logs.show', $log) }}">{{ __('Open full page') }}</a>
    </div>
</div>
