@props([
    'empty' => 'No records found.',
])

<div {{ $attributes->merge(['class' => 'ui-table-wrap table-stack']) }}>
    <table class="ui-table table-stack">
        @isset($head)
            <thead>
                <tr>
                    {{ $head }}
                </tr>
            </thead>
        @endisset

        <tbody>
            {{ $slot }}
        </tbody>
    </table>

    @isset($emptyState)
        <div class="ui-table-empty">
            {{ $emptyState }}
        </div>
    @endisset
</div>
