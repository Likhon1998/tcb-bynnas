<?php

namespace Tests\Feature;

use App\Enums\WorkType;
use App\Models\Location;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerAttendance;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkerAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_workers_or_attendance(): void
    {
        $this->get(route('workers.index'))->assertRedirect(route('login'));
        $this->get(route('attendance.index'))->assertRedirect(route('login'));
    }

    public function test_worker_crud_and_location_filter(): void
    {
        $user = User::factory()->create();
        $locationA = Location::factory()->create(['name' => 'Site A']);
        $locationB = Location::factory()->create(['name' => 'Site B']);

        $this->actingAs($user)->post(route('workers.store'), [
            'name' => 'Hasan Loader',
            'phone' => '01711112222',
            'address' => 'Mirpur',
            'location_id' => $locationA->id,
            'position' => 'Loader',
            'daily_wage' => 750,
            'is_active' => '1',
            'notes' => 'Reliable',
        ])->assertRedirect();

        Worker::factory()->create([
            'name' => 'Other Worker',
            'location_id' => $locationB->id,
        ]);

        $this->actingAs($user)
            ->get(route('workers.index', ['location_id' => $locationA->id, 'search' => 'Hasan']))
            ->assertOk()
            ->assertSee('Hasan Loader')
            ->assertDontSee('Other Worker');

        $worker = Worker::query()->where('name', 'Hasan Loader')->firstOrFail();

        $this->actingAs($user)
            ->get(route('workers.show', $worker))
            ->assertOk()
            ->assertSee(__('Attendance history'))
            ->assertSee(__('Shipment participation'));
    }

    public function test_daily_attendance_supports_multiple_workers_and_blocks_duplicates(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $otherLocation = Location::factory()->create();
        $workers = Worker::factory()->count(2)->create(['location_id' => $location->id, 'daily_wage' => 800]);

        $this->actingAs($user)->post(route('attendance.store'), [
            'attendance_date' => now()->toDateString(),
            'location_id' => $location->id,
            'shift_code' => 'main',
            'entries' => [
                [
                    'worker_id' => $workers[0]->id,
                    'work_type' => WorkType::ProductUnloading->value,
                    'responsibility' => 'Unload truck',
                    'check_in' => '09:00',
                    'check_out' => '17:00',
                    'wage_amount' => 800,
                ],
                [
                    'worker_id' => $workers[1]->id,
                    'work_type' => WorkType::ProductCounting->value,
                    'responsibility' => 'Count bags',
                    'check_in' => '09:30',
                    'check_out' => '16:30',
                    'wage_amount' => 750,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('worker_attendances', 2);
        $this->assertDatabaseHas('worker_attendances', [
            'worker_id' => $workers[0]->id,
            'location_id' => $location->id,
            'work_type' => WorkType::ProductUnloading->value,
        ]);

        // Same worker + location + date + shift blocked.
        $this->actingAs($user)->post(route('attendance.store'), [
            'attendance_date' => now()->toDateString(),
            'location_id' => $location->id,
            'shift_code' => 'main',
            'entries' => [
                [
                    'worker_id' => $workers[0]->id,
                    'work_type' => WorkType::Other->value,
                ],
            ],
        ])->assertSessionHasErrors('entries');

        // Same worker at a different location on the same day is allowed.
        $this->actingAs($user)->post(route('attendance.store'), [
            'attendance_date' => now()->toDateString(),
            'location_id' => $otherLocation->id,
            'shift_code' => 'main',
            'entries' => [
                [
                    'worker_id' => $workers[0]->id,
                    'work_type' => WorkType::ProductDistribution->value,
                    'wage_amount' => 500,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('worker_attendances', 3);
    }

    public function test_separate_shift_allows_second_entry_same_day(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $worker = Worker::factory()->create(['location_id' => $location->id]);
        $service = app(AttendanceService::class);

        $service->recordDaily(
            [
                'attendance_date' => now()->toDateString(),
                'location_id' => $location->id,
                'shift_code' => 'morning',
            ],
            [[
                'worker_id' => $worker->id,
                'work_type' => WorkType::SalesOperations->value,
                'wage_amount' => 400,
            ]],
            $user,
        );

        $service->recordDaily(
            [
                'attendance_date' => now()->toDateString(),
                'location_id' => $location->id,
                'shift_code' => 'evening',
            ],
            [[
                'worker_id' => $worker->id,
                'work_type' => WorkType::SalesOperations->value,
                'wage_amount' => 450,
            ]],
            $user,
        );

        $this->assertSame(2, WorkerAttendance::query()->where('worker_id', $worker->id)->count());

        $this->expectException(ValidationException::class);
        $service->recordDaily(
            [
                'attendance_date' => now()->toDateString(),
                'location_id' => $location->id,
                'shift_code' => 'morning',
            ],
            [[
                'worker_id' => $worker->id,
                'work_type' => WorkType::Other->value,
            ]],
            $user,
        );
    }

    public function test_daily_summary_monthly_report_and_labour_cost(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $worker = Worker::factory()->create(['location_id' => $location->id, 'name' => 'Cost Worker']);
        $service = app(AttendanceService::class);

        $service->recordDaily(
            [
                'attendance_date' => now()->toDateString(),
                'location_id' => $location->id,
            ],
            [[
                'worker_id' => $worker->id,
                'work_type' => WorkType::ProductStorage->value,
                'working_hours' => 8,
                'wage_amount' => 900,
            ]],
            $user,
        );

        $summary = $service->dailySummary(now()->toDateString(), $location->id);
        $this->assertSame(1, $summary['workers']);
        $this->assertSame('900.00', $summary['labour_cost']);

        $this->actingAs($user)
            ->get(route('attendance.daily-summary', ['date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee(__('Daily Worker Summary'))
            ->assertSee('900.00');

        $this->actingAs($user)
            ->get(route('attendance.monthly-report', [
                'year' => now()->year,
                'month' => now()->month,
            ]))
            ->assertOk()
            ->assertSee(__('Monthly Attendance Report'))
            ->assertSee('Cost Worker');

        $this->actingAs($user)
            ->get(route('attendance.labour-cost', [
                'date_from' => now()->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('900.00');
    }

    public function test_worker_with_attendance_is_deactivated_instead_of_hard_removed(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $worker = Worker::factory()->create(['location_id' => $location->id, 'is_active' => true]);

        app(AttendanceService::class)->recordDaily(
            [
                'attendance_date' => now()->toDateString(),
                'location_id' => $location->id,
            ],
            [[
                'worker_id' => $worker->id,
                'work_type' => WorkType::Other->value,
                'wage_amount' => 100,
            ]],
            $user,
        );

        $this->actingAs($user)
            ->delete(route('workers.destroy', $worker))
            ->assertRedirect(route('workers.index'));

        $this->assertFalse($worker->fresh()->trashed());
        $this->assertFalse($worker->fresh()->is_active);
    }
}
