<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchLocationIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_branch_manager_only_sees_own_location_data(): void
    {
        $locationOne = Location::factory()->create(['name' => 'Branch Alpha', 'code' => 'ALPHA']);
        $locationTwo = Location::factory()->create(['name' => 'Branch Beta', 'code' => 'BETA']);
        $product = Product::factory()->create(['name' => 'Test Rice']);

        $manager = User::factory()->locationManager($locationOne->id)->create([
            'email' => 'alpha-manager@tcb.test',
        ]);

        $foreignSale = Sale::query()->create([
            'location_id' => $locationTwo->id,
            'sale_date' => now()->toDateString(),
            'status' => SaleStatus::Draft,
            'transaction_type' => SaleTransactionType::Sale,
            'subtotal' => 0,
            'discount_amount' => 0,
            'total_amount' => 0,
            'created_by' => $manager->id,
        ]);

        $this->actingAs($manager)->get(route('locations.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('users.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('products.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('products.index'))->assertOk();

        $inventory = $this->actingAs($manager)->get(route('inventory.index'));
        $inventory->assertOk();
        $this->assertCount(1, $inventory->viewData('locations'));
        $this->assertTrue($inventory->viewData('locations')->contains('id', $locationOne->id));
        $this->assertFalse($inventory->viewData('locations')->contains('id', $locationTwo->id));

        $this->actingAs($manager)
            ->get(route('inventory.show', [$locationTwo, $product]))
            ->assertForbidden();

        $dashboard = $this->actingAs($manager)->get(route('dashboard'));
        $dashboard->assertOk()
            ->assertSee(__('Branch dashboard'))
            ->assertSee('Branch Alpha')
            ->assertSee(__('Quick actions'))
            ->assertDontSee(__('Live operations across all locations'));
        $dashboardLocations = collect($dashboard->viewData('locations'));
        $this->assertCount(1, $dashboardLocations);
        $this->assertTrue($dashboardLocations->contains(fn ($row) => (int) ($row['id'] ?? $row['location_id'] ?? 0) === (int) $locationOne->id
            || (isset($row['name']) && $row['name'] === 'Branch Alpha')
            || (is_object($row) && (int) $row->id === (int) $locationOne->id)));
        $this->assertTrue((bool) $dashboard->viewData('dashboard')['is_branch_view']);

        $this->actingAs($manager)->get(route('sales.show', $foreignSale))->assertForbidden();

        $this->actingAs($manager)->post(route('sales.store'), [
            'location_id' => $locationTwo->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]],
        ])->assertSessionHasErrors('location_id');
    }

    public function test_super_admin_can_see_all_locations(): void
    {
        $locationOne = Location::factory()->create(['name' => 'Branch Alpha', 'code' => 'ALPHA']);
        $locationTwo = Location::factory()->create(['name' => 'Branch Beta', 'code' => 'BETA']);
        $admin = User::factory()->create(['email' => 'owner@tcb.test']);

        $inventory = $this->actingAs($admin)->get(route('inventory.index'));
        $inventory->assertOk();
        $this->assertTrue($inventory->viewData('locations')->contains('id', $locationOne->id));
        $this->assertTrue($inventory->viewData('locations')->contains('id', $locationTwo->id));

        $this->actingAs($admin)->get(route('locations.index'))->assertOk();
        $this->actingAs($admin)->get(route('products.create'))->assertOk();
    }

    public function test_admin_can_assign_manager_from_user_form(): void
    {
        $admin = User::factory()->create(['email' => 'owner@tcb.test']);
        $location = Location::factory()->create(['name' => 'Depot North', 'code' => 'NORTH']);
        $manager = User::factory()->locationManager()->create([
            'email' => 'north-manager@tcb.test',
            'location_id' => null,
        ]);

        $this->actingAs($admin)
            ->put(route('users.update', $manager), [
                'name' => $manager->name,
                'email' => $manager->email,
                'role_id' => $manager->role_id,
                'location_id' => $location->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));

        $manager->refresh();
        $this->assertSame($location->id, $manager->location_id);

        $create = $this->actingAs($manager)->get(route('shipments.create'));
        $create->assertOk();
        $this->assertCount(1, $create->viewData('locations'));
        $create->assertSee(__('Your account is locked to this location. Only admin can change it.'), false);
    }
}
