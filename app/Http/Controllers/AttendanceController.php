<?php

namespace App\Http\Controllers;

use App\Enums\WorkType;
use App\Http\Requests\Attendance\StoreDailyAttendanceRequest;
use App\Models\Worker;
use App\Models\WorkerAttendance;
use App\Services\AttendanceService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService)
    {
    }

    public function index(Request $request): View
    {
        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? $request->input('location_id') : null,
        );

        $attendances = LocationAccess::constrain(WorkerAttendance::query(), $request->user())
            ->with(['worker', 'location', 'recorder'])
            ->date($request->string('date')->toString() ?: now()->toDateString())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->search($request->string('search')->trim()->toString())
            ->orderBy('location_id')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        $summary = $this->attendanceService->dailySummary(
            $request->string('date')->toString() ?: now()->toDateString(),
            $locationId,
        );

        return view('attendance.index', [
            'attendances' => $attendances,
            'summary' => $summary,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'filters' => [
                'date' => $request->string('date')->toString() ?: now()->toDateString(),
                'location_id' => $request->string('location_id')->toString(),
                'search' => $request->string('search')->toString(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();

        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->string('location_id')->toString() ?: null,
        );

        $workers = LocationAccess::constrain(Worker::query(), $request->user())
            ->with('location')
            ->active()
            ->when($locationId, fn ($q) => $q->orderByRaw('case when location_id = ? then 0 else 1 end', [$locationId]))
            ->orderBy('name')
            ->get();

        $alreadyMarked = collect();
        if ($locationId) {
            $alreadyMarked = WorkerAttendance::query()
                ->where('location_id', $locationId)
                ->whereDate('attendance_date', $date)
                ->where('shift_code', $request->string('shift_code')->toString() ?: 'main')
                ->pluck('worker_id');
        }

        return view('attendance.create', [
            'locations' => LocationAccess::accessibleLocations($request->user())
                ->filter(fn ($l) => $l->is_active)
                ->values(),
            'workers' => $workers,
            'workTypes' => WorkType::cases(),
            'alreadyMarked' => $alreadyMarked,
            'filters' => [
                'date' => $date,
                'location_id' => (string) ($locationId ?? ''),
                'shift_code' => $request->string('shift_code')->toString() ?: 'main',
            ],
        ]);
    }

    public function store(StoreDailyAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->attendanceService->recordDaily(
                [
                    'attendance_date' => $data['attendance_date'],
                    'location_id' => $data['location_id'],
                    'shift_code' => $data['shift_code'] ?: 'main',
                ],
                array_values($data['entries']),
                $request->user(),
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['entries' => $exception->getMessage()]);
        }

        return redirect()
            ->route('attendance.index', [
                'date' => $data['attendance_date'],
                'location_id' => $data['location_id'],
            ])
            ->with('status', __('Daily attendance recorded successfully.'));
    }

    public function edit(Request $request, WorkerAttendance $attendance): View
    {
        LocationAccess::assertCanAccess($request->user(), $attendance->location_id);

        $attendance->load(['worker', 'location']);

        return view('attendance.edit', [
            'attendance' => $attendance,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'workers' => LocationAccess::constrain(Worker::query(), $request->user())->orderBy('name')->get(),
            'workTypes' => WorkType::cases(),
        ]);
    }

    public function update(Request $request, WorkerAttendance $attendance): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $attendance->location_id);

        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'location_id' => ['required', 'exists:locations,id'],
            'worker_id' => ['required', 'exists:workers,id'],
            'shift_code' => ['nullable', 'string', 'max:32'],
            'work_type' => ['required', Rule::enum(WorkType::class)],
            'responsibility' => ['nullable', 'string', 'max:255'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'working_hours' => ['nullable', 'numeric', 'min:0'],
            'wage_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        LocationAccess::assertCanAccessOrFailValidation($request->user(), $data['location_id']);

        try {
            $this->attendanceService->update($attendance, $data, $request->user());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['worker_id' => $exception->getMessage()]);
        }

        return redirect()
            ->route('attendance.index', [
                'date' => $data['attendance_date'],
                'location_id' => $data['location_id'],
            ])
            ->with('status', __('Attendance updated.'));
    }

    public function destroy(Request $request, WorkerAttendance $attendance): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $attendance->location_id);

        $date = $attendance->attendance_date?->toDateString();
        $locationId = $attendance->location_id;
        $attendance->delete();

        return redirect()
            ->route('attendance.index', ['date' => $date, 'location_id' => $locationId])
            ->with('status', __('Attendance entry removed.'));
    }

    public function dailySummary(Request $request): View
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();

        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? (int) $request->input('location_id') : null,
        );

        $summary = $this->attendanceService->dailySummary($date, $locationId);

        $byLocation = LocationAccess::constrain(WorkerAttendance::query(), $request->user())
            ->with('location')
            ->whereDate('attendance_date', $date)
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->get()
            ->groupBy('location_id')
            ->map(function ($group) {
                return [
                    'location' => $group->first()->location,
                    'workers' => $group->pluck('worker_id')->unique()->count(),
                    'entries' => $group->count(),
                    'labour_cost' => number_format((float) $group->sum(fn ($row) => (float) ($row->wage_amount ?? 0)), 2),
                    'hours' => number_format((float) $group->sum(fn ($row) => (float) ($row->working_hours ?? 0)), 2),
                ];
            })
            ->values();

        return view('attendance.daily-summary', [
            'date' => $date,
            'summary' => $summary,
            'byLocation' => $byLocation,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'filters' => [
                'date' => $date,
                'location_id' => $request->string('location_id')->toString(),
            ],
        ]);
    }

    public function monthlyReport(Request $request): View
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $month = $request->integer('month') ?: (int) now()->format('n');

        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? (int) $request->input('location_id') : null,
        );

        $workerId = $request->filled('worker_id') ? (int) $request->input('worker_id') : null;

        $report = $this->attendanceService->monthlyReport($year, $month, $locationId, $workerId);

        return view('attendance.monthly-report', [
            'report' => $report,
            'year' => $year,
            'month' => $month,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'workers' => LocationAccess::constrain(Worker::query(), $request->user())->orderBy('name')->get(),
            'filters' => [
                'year' => $year,
                'month' => $month,
                'location_id' => $request->string('location_id')->toString(),
                'worker_id' => $request->string('worker_id')->toString(),
            ],
        ]);
    }

    public function labourCost(Request $request): View
    {
        $from = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('date_to')->toString() ?: now()->toDateString();

        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->string('location_id')->toString() ?: null,
        );

        $rows = LocationAccess::constrain(WorkerAttendance::query(), $request->user())
            ->with(['worker', 'location'])
            ->dateBetween($from, $to)
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->worker($request->string('worker_id')->toString())
            ->orderBy('attendance_date')
            ->get();

        $total = number_format((float) $rows->sum(fn ($row) => (float) ($row->wage_amount ?? 0)), 2, '.', '');

        return view('attendance.labour-cost', [
            'rows' => $rows,
            'total' => $total,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'workers' => LocationAccess::constrain(Worker::query(), $request->user())->orderBy('name')->get(),
            'filters' => [
                'date_from' => $from,
                'date_to' => $to,
                'location_id' => $request->string('location_id')->toString(),
                'worker_id' => $request->string('worker_id')->toString(),
            ],
        ]);
    }
}
