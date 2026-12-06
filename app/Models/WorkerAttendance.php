<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\WorkType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerAttendance extends Model
{
    protected $fillable = [
        'worker_id',
        'location_id',
        'attendance_date',
        'shift_code',
        'status',
        'work_type',
        'responsibility',
        'check_in',
        'check_out',
        'working_hours',
        'wage_amount',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'status' => AttendanceStatus::class,
            'work_type' => WorkType::class,
            'working_hours' => 'decimal:2',
            'wage_amount' => 'decimal:2',
        ];
    }

    public function scopeDate(Builder $query, ?string $date): Builder
    {
        if (blank($date)) {
            return $query;
        }

        return $query->whereDate('attendance_date', $date);
    }

    public function scopeDateBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        if (filled($from)) {
            $query->whereDate('attendance_date', '>=', $from);
        }

        if (filled($to)) {
            $query->whereDate('attendance_date', '<=', $to);
        }

        return $query;
    }

    public function scopeLocation(Builder $query, ?string $locationId): Builder
    {
        if (blank($locationId)) {
            return $query;
        }

        return $query->where('location_id', $locationId);
    }

    public function scopeWorker(Builder $query, ?string $workerId): Builder
    {
        if (blank($workerId)) {
            return $query;
        }

        return $query->where('worker_id', $workerId);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $builder) use ($like) {
            $builder
                ->where('responsibility', 'like', $like)
                ->orWhere('notes', 'like', $like)
                ->orWhere('shift_code', 'like', $like)
                ->orWhereHas('worker', function (Builder $workerQuery) use ($like) {
                    $workerQuery->where('name', 'like', $like)->orWhere('phone', 'like', $like);
                });
        });
    }

    public function startTimeDisplay(): ?string
    {
        return $this->check_in ? substr((string) $this->check_in, 0, 5) : null;
    }

    public function endTimeDisplay(): ?string
    {
        return $this->check_out ? substr((string) $this->check_out, 0, 5) : null;
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
