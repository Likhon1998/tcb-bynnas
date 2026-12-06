<?php

namespace App\Http\Requests\Attendance;

use App\Enums\WorkType;
use App\Support\LocationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDailyAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'attendance_date' => ['required', 'date'],
            'location_id' => ['required', 'exists:locations,id'],
            'shift_code' => ['nullable', 'string', 'max:32'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.worker_id' => ['required', 'distinct', 'exists:workers,id'],
            'entries.*.work_type' => ['required', Rule::enum(WorkType::class)],
            'entries.*.responsibility' => ['nullable', 'string', 'max:255'],
            'entries.*.check_in' => ['nullable', 'date_format:H:i'],
            'entries.*.check_out' => ['nullable', 'date_format:H:i'],
            'entries.*.working_hours' => ['nullable', 'numeric', 'min:0'],
            'entries.*.wage_amount' => ['nullable', 'numeric', 'min:0'],
            'entries.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function passedValidation(): void
    {
        LocationAccess::assertCanAccessOrFailValidation($this->user(), $this->input('location_id'));
    }
}
