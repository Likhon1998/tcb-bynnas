@php
    $today = \Carbon\Carbon::today()->toDateString();
    $selectedDate = $dashboard['date'] ?? $today;
@endphp

<form method="GET" action="{{ route('dashboard') }}" class="dash-date-picker" data-dash-date-form>
    <label for="dashboard-date" class="dash-date-picker-label">{{ __('Date') }}</label>
    <input
        id="dashboard-date"
        type="date"
        name="date"
        value="{{ $selectedDate }}"
        max="{{ $today }}"
        class="dash-date-picker-input"
        data-dash-date-input
    >
    @if ($selectedDate !== $today)
        <a href="{{ route('dashboard') }}" class="dash-date-picker-today">{{ __('Today') }}</a>
    @endif
</form>
