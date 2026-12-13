@props([
    'title' => __('How daily work flows'),
    'subtitle' => __('Follow these steps in order so stock and sales stay correct.'),
    'steps' => [],
])

@php
    $visible = collect($steps)->filter(fn ($step) => ($step['show'] ?? true))->values();
@endphp

@if ($visible->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'workflow-strip']) }} aria-label="{{ $title }}">
        <div class="workflow-strip-head">
            <div class="min-w-0">
                <h2>{{ $title }}</h2>
                <p>{{ $subtitle }}</p>
            </div>
        </div>
        <ol class="workflow-strip-steps">
            @foreach ($visible as $index => $step)
                <li>
                    <a href="{{ $step['href'] }}" class="workflow-step">
                        <span class="workflow-step-index" aria-hidden="true">{{ $index + 1 }}</span>
                        <span class="workflow-step-icon" aria-hidden="true">
                            <x-icon :name="$step['icon']" :size="16" />
                        </span>
                        <span class="workflow-step-copy">
                            <strong>{{ $step['label'] }}</strong>
                            <em>{{ $step['hint'] }}</em>
                        </span>
                        <span class="workflow-step-go" aria-hidden="true">
                            <x-icon name="arrow-right" :size="14" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
