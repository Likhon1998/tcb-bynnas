@props([
    'items' => [],
])

@php
    $rows = collect($items ?? [])
        ->reject(fn ($value, $key) => in_array((string) $key, ['old', 'new'], true))
        ->all();
@endphp

@if ($rows !== [])
    <ul {{ $attributes->class('detail-prop-list') }}>
        @foreach ($rows as $key => $value)
            <li>
                <span>{{ \App\Models\ActivityLog::labelForKey((string) $key) }}</span>
                <strong>{{ \App\Models\ActivityLog::formatValue($value) }}</strong>
            </li>
        @endforeach
    </ul>
@endif
