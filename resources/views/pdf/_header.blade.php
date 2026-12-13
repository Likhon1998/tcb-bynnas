@php
    $appName = $appName ?? config('app.name', 'TCB Inventory');
    $logoPath = public_path('images/bynnas-tcb-logo.png');
    $markPath = public_path('images/bynnas-tcb-mark.png');
    $logoSrc = is_file($logoPath) ? $logoPath : (is_file($markPath) ? $markPath : null);
    $generatedAt = $generatedAt ?? now()->translatedFormat('d M Y, H:i');
@endphp
<div class="brand-bar">
    <table class="brand-table">
        <tr>
            <td width="62%">
                <table class="brand-table">
                    <tr>
                        @if ($logoSrc)
                            <td width="42" style="width:42px;">
                                <img class="logo" src="{{ $logoSrc }}" alt="{{ $appName }}">
                            </td>
                        @endif
                        <td>
                            <div class="brand-name">{{ $appName }}</div>
                            <div class="brand-tag">{{ __('Operational inventory reporting') }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td width="38%" class="meta">
                <strong>{{ __('Official report') }}</strong>
                {{ __('Generated :datetime', ['datetime' => $generatedAt]) }}
            </td>
        </tr>
    </table>
</div>
