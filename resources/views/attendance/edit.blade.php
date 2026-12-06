<x-layouts.app :title="__('Edit Attendance')" :subtitle="__('Update a single attendance entry')">
    <div class="form-page">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-ink-soft">{{ __('Attendance') }}</p>
                <h1 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ __('Edit Entry') }}</h1>
            </div>
            <x-button href="{{ route('attendance.index', ['date' => $attendance->attendance_date?->toDateString()]) }}" variant="secondary">{{ __('Back') }}</x-button>
        </div>

        <x-card>
            <form method="POST" action="{{ route('attendance.update', $attendance) }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                <div class="grid gap-4 md:grid-cols-2">
                    <x-form.input name="attendance_date" :label="__('Date')" type="date" :value="old('attendance_date', $attendance->attendance_date?->format('Y-m-d'))" required />
                    <x-form.select name="location_id" :label="__('Location')" required>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id', $attendance->location_id) === (string) $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="worker_id" :label="__('Worker')" required>
                        @foreach ($workers as $worker)
                            <option value="{{ $worker->id }}" @selected((string) old('worker_id', $attendance->worker_id) === (string) $worker->id)>{{ $worker->name }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="shift_code" :label="__('Shift')" :value="old('shift_code', $attendance->shift_code)" />
                    <x-form.select name="work_type" :label="__('Work Type')" required>
                        @foreach ($workTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('work_type', $attendance->work_type?->value) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </x-form.select>
                    <x-form.input name="responsibility" :label="__('Responsibility')" :value="old('responsibility', $attendance->responsibility)" />
                    <x-form.input name="check_in" :label="__('Start Time')" type="time" :value="old('check_in', $attendance->startTimeDisplay())" />
                    <x-form.input name="check_out" :label="__('End Time')" type="time" :value="old('check_out', $attendance->endTimeDisplay())" />
                    <x-form.input name="working_hours" :label="__('Working Hours')" type="number" step="0.01" min="0" :value="old('working_hours', $attendance->working_hours)" />
                    <x-form.input name="wage_amount" :label="__('Daily Wage')" type="number" step="0.01" min="0" :value="old('wage_amount', $attendance->wage_amount)" />
                    <div class="md:col-span-2">
                        <x-form.textarea name="notes" :label="__('Notes')" :value="old('notes', $attendance->notes)" rows="3" />
                    </div>
                </div>
                <div class="flex justify-end gap-3 form-actions">
                    <x-button href="{{ route('attendance.index') }}" variant="ghost">{{ __('Cancel') }}</x-button>
                    <x-button type="submit">{{ __('Update') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>