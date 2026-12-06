@props([
    'name',
    'label' => null,
    'value' => '1',
    'checked' => false,
])

<label class="inline-flex items-center gap-2.5 text-sm font-medium text-ink">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked(old($name, $checked))
        {{ $attributes->merge(['class' => 'size-4 rounded border-sidebar-border text-ink focus:ring-brand-400/40']) }}
    >
    <span>{{ $label ?? $slot }}</span>
</label>
