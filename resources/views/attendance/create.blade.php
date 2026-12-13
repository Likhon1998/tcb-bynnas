<x-layouts.app :title="__('Record Attendance')" :subtitle="__('Select date, location and multiple workers')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Attendance') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Daily Attendance Entry') }}</h1>
                <p class="mt-1 text-sm font-medium text-ink-muted">{{ __('Duplicates for the same worker, location, date and shift are blocked.') }}</p>
            </div>
            <x-button href="{{ route('attendance.index') }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <form method="GET" action="{{ route('attendance.create') }}" class="mb-6 grid gap-3 md:grid-cols-4">
                <div>
                    <label class="ui-label">{{ __('Date') }}</label>
                    <input type="date" name="date" value="{{ $filters['date'] }}" class="ui-input" required>
                </div>
                <x-form.select name="location_id" :label="__('Location')">
                    <option value="">{{ __('Select location') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected($filters['location_id'] == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </x-form.select>
                <div>
                    <label class="ui-label">{{ __('Shift') }}</label>
                    <input type="text" name="shift_code" value="{{ $filters['shift_code'] }}" class="ui-input" placeholder="{{ __('e.g. main') }}">
                </div>
                <div class="flex items-end">
                    <x-button type="submit" variant="secondary">{{ __('Load workers') }}</x-button>
                </div>
            </form>

            @if (! $filters['location_id'])
                <x-alert type="info">{{ __('Choose a date and location to select workers quickly.') }}</x-alert>
            @else
                <form method="POST" action="{{ route('attendance.store') }}" class="space-y-2.5" data-attendance-form>
                    @csrf
                    <input type="hidden" name="attendance_date" value="{{ $filters['date'] }}">
                    <input type="hidden" name="location_id" value="{{ $filters['location_id'] }}">
                    <input type="hidden" name="shift_code" value="{{ $filters['shift_code'] }}">

                    @error('entries')
                        <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-ink-muted">{{ __('Tick workers present, then set work type and optional times/wages.') }}</p>
                        <div class="flex gap-2">
                            <x-button type="button" variant="secondary" size="sm" data-select-all>{{ __('Select all') }}</x-button>
                            <x-button type="button" variant="ghost" size="sm" data-clear-all>{{ __('Clear') }}</x-button>
                        </div>
                    </div>

                    <div class="space-y-3" data-worker-options>
                        @foreach ($workers as $index => $worker)
                            @php $disabled = $alreadyMarked->contains($worker->id); @endphp
                            <div class="rounded-2xl border border-sidebar-border bg-surface/50 p-4 {{ $disabled ? 'opacity-60' : '' }}" data-worker-card>
                                <label class="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        class="mt-1 rounded border-sidebar-border"
                                        data-worker-toggle
                                        value="{{ $worker->id }}"
                                        @disabled($disabled)
                                        data-wage="{{ $worker->daily_wage }}"
                                        data-type="{{ $worker->position }}"
                                    >
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-bold text-ink">{{ $worker->name }}</span>
                                        <span class="block text-xs text-ink-muted">
                                            {{ $worker->phone ?: __('No mobile') }}
                                            · {{ __('Primary') }}: {{ $worker->location?->name }}
                                            · {{ $worker->position ?: __('No type') }}
                                            @if ($disabled)
                                                · {{ __('Already marked for this shift') }}
                                            @endif
                                        </span>
                                    </span>
                                </label>

                                <div class="mt-3 hidden grid gap-3 md:grid-cols-3 lg:grid-cols-6" data-worker-fields>
                                    <input type="hidden" data-field="worker_id" disabled>
                                    <div>
                                        <label class="ui-label">{{ __('Work type') }}</label>
                                        <select class="ui-input" data-field="work_type" disabled>
                                            @foreach ($workTypes as $type)
                                                <option value="{{ $type->value }}" @selected($type === \App\Enums\WorkType::ProductUnloading)>{{ $type->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="ui-label">{{ __('Responsibility') }}</label>
                                        <input type="text" class="ui-input" data-field="responsibility" disabled placeholder="{{ __('Optional') }}">
                                    </div>
                                    <div>
                                        <label class="ui-label">{{ __('Start') }}</label>
                                        <input type="time" class="ui-input" data-field="check_in" disabled>
                                    </div>
                                    <div>
                                        <label class="ui-label">{{ __('End') }}</label>
                                        <input type="time" class="ui-input" data-field="check_out" disabled>
                                    </div>
                                    <div>
                                        <label class="ui-label">{{ __('Hours') }}</label>
                                        <input type="number" step="0.01" min="0" class="ui-input" data-field="working_hours" disabled>
                                    </div>
                                    <div>
                                        <label class="ui-label">{{ __('Daily wage') }}</label>
                                        <input type="number" step="0.01" min="0" class="ui-input" data-field="wage_amount" disabled value="{{ $worker->daily_wage }}">
                                    </div>
                                    <div class="md:col-span-3 lg:col-span-6">
                                        <label class="ui-label">{{ __('Notes') }}</label>
                                        <input type="text" class="ui-input" data-field="notes" disabled>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="form-actions">
                        <x-button href="{{ route('attendance.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                        <x-button type="submit">{{ __('Save attendance') }}</x-button>
                    </div>
                </form>
            @endif
        </x-card>
    </div>
</x-layouts.app>