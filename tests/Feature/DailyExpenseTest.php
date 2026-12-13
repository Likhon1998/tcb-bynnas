<?php

namespace Tests\Feature;

use App\Models\DailyExpense;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_is_deducted_from_todays_sales_net_on_dashboard(): void
    {
        $adminRole = Role::query()->where('slug', 'super-admin')->first()
            ?? Role::factory()->create(['slug' => 'super-admin', 'name' => 'Super Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $location = Location::factory()->create();

        DailyExpense::query()->create([
            'location_id' => $location->id,
            'expense_date' => now()->toDateString(),
            'title' => 'Tea',
            'amount' => 50,
            'created_by' => $admin->id,
        ]);

        $cards = app(DashboardService::class)->build($admin)['cards'];

        $this->assertSame('50.00', $cards['todays_expenses']);
        $this->assertSame(
            number_format((float) $cards['todays_sales'] - 50, 2, '.', ''),
            $cards['todays_sales_net']
        );
    }

    public function test_manager_can_store_expense_for_own_location_only(): void
    {
        $managerRole = Role::query()->where('slug', 'location-manager')->first()
            ?? Role::factory()->create(['slug' => 'location-manager', 'name' => 'Location Manager']);

        $own = Location::factory()->create();
        $other = Location::factory()->create();
        $manager = User::factory()->create([
            'role_id' => $managerRole->id,
            'location_id' => $own->id,
        ]);

        $this->actingAs($manager)
            ->post(route('expenses.store'), [
                'location_id' => $own->id,
                'expense_date' => now()->toDateString(),
                'items' => [
                    ['title' => 'Labour', 'amount' => 120, 'notes' => ''],
                    ['title' => 'Tea', 'amount' => 30, 'notes' => ''],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('daily_expenses', [
            'location_id' => $own->id,
            'title' => 'Labour',
            'amount' => 120,
        ]);
        $this->assertDatabaseHas('daily_expenses', [
            'location_id' => $own->id,
            'title' => 'Tea',
            'amount' => 30,
        ]);

        $this->actingAs($manager)
            ->post(route('expenses.store'), [
                'location_id' => $other->id,
                'expense_date' => now()->toDateString(),
                'items' => [
                    ['title' => 'Blocked', 'amount' => 10, 'notes' => ''],
                ],
            ])
            ->assertSessionHasErrors('location_id');
    }
}
