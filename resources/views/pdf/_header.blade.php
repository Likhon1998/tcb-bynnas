@php
    $appName = $appName ?? config('app.name', 'TCB Inventory');
    $logoPath = public_path('images/bynnas-tcb-logo.png');
    $markPath = public_path('images/bynnas-tcb-mark.png');
    $logoSrc = is_file($logoPath) ? $logoPath : (is_file($markPath) ? $markPath : null);
    $generatedAt = $generatedAt ?? now()->translatedFormat('d M Y, H:i');
@endphp
<div class="letterhead">
    <table class="letterhead-table">
        <tr>
            <td class="letterhead-brand" width="58%">
                @if ($logoSrc)
                    <img class="logo" src="{{ $logoSrc }}" alt="{{ $appName }}">
                @else
                    <div class="brand-name">{{ $appName }}</div>
                @endif
            </td>
            <td class="letterhead-meta" width="42%">
                <div class="meta-label">{{ __('Official report') }}</div>
                <div class="meta-date">{{ __('Generated :datetime', ['datetime' => $generatedAt]) }}</div>
            </td>
        </tr>
    </table>
</div>
