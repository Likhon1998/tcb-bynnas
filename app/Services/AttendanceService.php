<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\WorkType;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerAttendance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AttendanceService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    /**
     * Record attendance for multiple workers at one location/date.
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $entries
     * @return array<int, WorkerAttendance>
     */
    public function recordDaily(array $header, array $entries, User $actor): array
    {
        if ($entries === []) {
            throw new InvalidArgumentException('Select at least one worker.');
        }

        return DB::transaction(function () use ($header, $entries, $actor) {
            $locationId = (int) $header['location_id'];
            $date = $header['attendance_date'];
            $shiftCode = $header['shift_code'] ?? 'main';
            $created = [];

            $workerIds = collect($entries)->pluck('worker_id')->filter()->map(fn ($id) => (int) $id);
            if ($workerIds->count() !== $workerIds->unique()->count()) {
                throw ValidationException::withMessages([
                    'entries' => 'The same worker was selected more than once for this attendance entry.',
                ]);
            }

            foreach ($entries as $entry) {
                $workerId = (int) $entry['worker_id'];

                $exists = WorkerAttendance::query()
                    ->where('worker_id', $workerId)
                    ->where('location_id', $locationId)
                    ->whereDate('attendance_date', $date)
                    ->where('shift_code', $shiftCode)
                    ->exists();

                if ($exists) {
                    $worker = Worker::query()->find($workerId);
                    throw ValidationException::withMessages([
                        'entries' => "Attendance already exists for {$worker?->name} at this location on {$date} (shift: {$shiftCode}).",
                    ]);
                }

                $worker = Worker::query()->findOrFail($workerId);
                $checkIn = $entry['check_in'] ?? null;
                $checkOut = $entry['check_out'] ?? null;
                $hours = $entry['working_hours'] ?? null;

                if (($hours === null || $hours === '') && $checkIn && $checkOut) {
                    $hours = $this->calculateHours($checkIn, $checkOut);
                }

                $wage = $entry['wage_amount'] ?? $worker->daily_wage;

                $attendance = WorkerAttendance::query()->create([
                    'worker_id' => $workerId,
                    'location_id' => $locationId,
                    'attendance_date' => $date,
                    'shift_code' => $shiftCode,
                    'status' => AttendanceStatus::Present,
                    'work_type' => $entry['work_type'] ?? WorkType::Other->value,
                    'responsibility' => $entry['responsibility'] ?? null,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'working_hours' => $hours !== null && $hours !== '' ? $hours : null,
                    'wage_amount' => $wage !== null && $wage !== '' ? $wage : null,
                    'notes' => $entry['notes'] ?? null,
                    'recorded_by' => $actor->id,
                ]);

                $created[] = $attendance;
            }

            $this->activityLogger->log(
                action: 'attendance.created',
                description: sprintf('Recorded attendance for %d worker(s) on %s', count($created), $date),
                user: $actor,
                locationId: $locationId,
                module: 'Workers',
                properties: [
                    'attendance_date' => $date,
                    'shift_code' => $shiftCode,
                    'worker_ids' => $workerIds->values()->all(),
                ],
            );

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WorkerAttendance $attendance, array $data, User $actor): WorkerAttendance
    {
        return DB::transaction(function () use ($attendance, $data, $actor) {
            $attendance = WorkerAttendance::query()->whereKey($attendance->id)->lockForUpdate()->firstOrFail();

            $locationId = (int) ($data['location_id'] ?? $attendance->location_id);
            $date = $data['attendance_date'] ?? $attendance->attendance_date->toDateString();
            $shiftCode = $data['shift_code'] ?? $attendance->shift_code;
            $workerId = (int) ($data['worker_id'] ?? $attendance->worker_id);

            $duplicate = WorkerAttendance::query()
                ->where('worker_id', $workerId)
                ->where('location_id', $locationId)
                ->whereDate('attendance_date', $date)
                ->where('shift_code', $shiftCode)
                ->where('id', '!=', $attendance->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'worker_id' => 'Attendance already exists for this worker, location, date and shift.',
                ]);
            }

            $checkIn = $data['check_in'] ?? null;
            $checkOut = $data['check_out'] ?? null;
            $hours = $data['working_hours'] ?? null;

            if (($hours === null || $hours === '') && $checkIn && $checkOut) {
                $hours = $this->calculateHours($checkIn, $checkOut);
            }

            $attendance->update([
                'worker_id' => $workerId,
                'location_id' => $locationId,
                'attendance_date' => $date,
                'shift_code' => $shiftCode,
                'work_type' => $data['work_type'] ?? $attendance->work_type,
                'responsibility' => $data['responsibility'] ?? null,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'working_hours' => $hours !== null && $hours !== '' ? $hours : null,
                'wage_amount' => $data['wage_amount'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $data['status'] ?? AttendanceStatus::Present,
            ]);

            $this->activityLogger->log(
                action: 'attendance.updated',
                description: "Updated attendance #{$attendance->id}",
                subject: $attendance,
                user: $actor,
                locationId: $locationId,
            );

            return $attendance->fresh(['worker', 'location']);
        });
    }

    public function calculateHours(string $start, string $end): ?string
    {
        try {
            $startAt = \Illuminate\Support\Carbon::parse($start);
            $endAt = \Illuminate\Support\Carbon::parse($end);

            if ($endAt->lessThanOrEqualTo($startAt)) {
                return null;
            }

            return number_format($startAt->floatDiffInHours($endAt), 2, '.', '');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{workers:int, labour_cost:string, hours:string}
     */
    public function dailySummary(string $date, ?int $locationId = null): array
    {
        $query = WorkerAttendance::query()->whereDate('attendance_date', $date);

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $rows = $query->get(['worker_id', 'wage_amount', 'working_hours']);

        return [
            'workers' => $rows->pluck('worker_id')->unique()->count(),
            'entries' => $rows->count(),
            'labour_cost' => number_format((float) $rows->sum(fn ($row) => (float) ($row->wage_amount ?? 0)), 2, '.', ''),
            'hours' => number_format((float) $rows->sum(fn ($row) => (float) ($row->working_hours ?? 0)), 2, '.', ''),
        ];
    }

    /**
     * @return array{days_present:int, labour_cost:string, hours:string, by_location:array<int, array{location_id:int, days:int, cost:string}>}
     */
    public function monthlyReport(int $year, int $month, ?int $locationId = null, ?int $workerId = null): array
    {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = \Illuminate\Support\Carbon::parse($from)->endOfMonth()->toDateString();

        $query = WorkerAttendance::query()
            ->with(['location', 'worker'])
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to);

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        if ($workerId) {
            $query->where('worker_id', $workerId);
        }

        $rows = $query->get();

        $byLocation = $rows->groupBy('location_id')->map(function ($group, $locId) {
            return [
                'location_id' => (int) $locId,
                'location_name' => $group->first()->location?->name,
                'days' => $group->pluck('attendance_date')->map->toDateString()->unique()->count(),
                'entries' => $group->count(),
                'cost' => number_format((float) $group->sum(fn ($row) => (float) ($row->wage_amount ?? 0)), 2, '.', ''),
            ];
        })->values()->all();

        return [
            'from' => $from,
            'to' => $to,
            'days_present' => $rows->pluck('attendance_date')->map->toDateString()->unique()->count(),
            'entries' => $rows->count(),
            'workers' => $rows->pluck('worker_id')->unique()->count(),
            'labour_cost' => number_format((float) $rows->sum(fn ($row) => (float) ($row->wage_amount ?? 0)), 2, '.', ''),
            'hours' => number_format((float) $rows->sum(fn ($row) => (float) ($row->working_hours ?? 0)), 2, '.', ''),
            'by_location' => $byLocation,
            'rows' => $rows,
        ];
    }
}
