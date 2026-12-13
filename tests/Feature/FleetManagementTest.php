<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Driver;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_fleet_modules(): void
    {
        $this->get(route('fleet.index'))->assertRedirect(route('login'));
        $this->get(route('drivers.index'))->assertRedirect(route('login'));
        $this->get(route('vehicles.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_and_update_driver(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('drivers.store'), [
            'name' => 'Karim Driver',
            'phone' => '01711001122',
            'address' => 'Mirpur, Dhaka',
            'license_number' => 'DL-7788',
            'nid_number' => '1990123456789',
            'is_active' => '1',
        ])->assertRedirect();

        $driver = Driver::query()->where('license_number', 'DL-7788')->first();
        $this->assertNotNull($driver);

        $this->actingAs($user)->put(route('drivers.update', $driver), [
            'name' => 'Karim Updated',
            'phone' => '01711001122',
            'address' => 'Mirpur, Dhaka',
            'license_number' => 'DL-7788',
            'nid_number' => '1990123456789',
            'is_active' => '1',
        ])->assertRedirect(route('drivers.show', $driver));

        $this->assertDatabaseHas('drivers', [
            'id' => $driver->id,
            'name' => 'Karim Updated',
        ]);
    }

    public function test_user_can_create_vehicle_with_optional_default_driver(): void
    {
        $user = User::factory()->create();
        $driver = Driver::factory()->create();

        $this->actingAs($user)->post(route('vehicles.store'), [
            'plate_number' => 'DHAKA-KA-99-1111',
            'type' => 'Truck',
            'name' => 'Fleet Truck 9',
            'notes' => 'Covered transport',
            'default_driver_id' => $driver->id,
            'capacity' => 5000,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('vehicles', [
            'plate_number' => 'DHAKA-KA-99-1111',
            'default_driver_id' => $driver->id,
            'type' => 'Truck',
        ]);
    }

    public function test_drivers_and_vehicles_can_be_searched(): void
    {
        $user = User::factory()->create();

        Driver::factory()->create(['name' => 'Searchable Driver', 'phone' => '01999888777']);
        Driver::factory()->create(['name' => 'Other Driver']);

        Vehicle::factory()->create(['plate_number' => 'SEARCH-VEH-01', 'type' => 'Van']);
        Vehicle::factory()->create(['plate_number' => 'OTHER-VEH-02', 'type' => 'Truck']);

        $this->actingAs($user)
            ->get(route('drivers.index', ['search' => 'Searchable']))
            ->assertOk()
            ->assertSee('Searchable Driver')
            ->assertDontSee('Other Driver');

        $this->actingAs($user)
            ->get(route('vehicles.index', ['search' => 'SEARCH-VEH']))
            ->assertOk()
            ->assertSee('SEARCH-VEH-01')
            ->assertDontSee('OTHER-VEH-02');
    }

    public function test_driver_and_vehicle_details_show_shipment_history(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $driver = Driver::factory()->create(['name' => 'History Driver']);
        $vehicle = Vehicle::factory()->create(['plate_number' => 'HIST-VEH-01']);
        $otherDriver = Driver::factory()->create(['name' => 'Alt Driver']);

        Shipment::query()->create([
            'location_id' => $location->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'shipment_date' => now()->toDateString(),
            'status' => ShipmentStatus::Received,
            'supplier_name' => 'Supplier A',
            'total_quantity' => 10,
            'total_cost' => 1000,
            'created_by' => $user->id,
        ]);

        // Same vehicle, different driver on another day — proves independence from default driver.
        Shipment::query()->create([
            'location_id' => $location->id,
            'driver_id' => $otherDriver->id,
            'vehicle_id' => $vehicle->id,
            'shipment_date' => now()->subDay()->toDateString(),
            'status' => ShipmentStatus::Received,
            'supplier_name' => 'Supplier B',
            'total_quantity' => 5,
            'total_cost' => 500,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('drivers.show', $driver))
            ->assertOk()
            ->assertSee(__('Shipment history'))
            ->assertSee('HIST-VEH-01')
            ->assertSee($location->name);

        $this->actingAs($user)
            ->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee(__('Shipment history'))
            ->assertSee('History Driver')
            ->assertSee('Alt Driver');
    }

    public function test_shipment_preserves_actual_driver_not_only_default(): void
    {
        $defaultDriver = Driver::factory()->create(['name' => 'Default Driver']);
        $actualDriver = Driver::factory()->create(['name' => 'Actual Trip Driver']);
        $vehicle = Vehicle::factory()->create([
            'plate_number' => 'TRIP-VEH-01',
            'default_driver_id' => $defaultDriver->id,
        ]);
        $location = Location::factory()->create();
        $user = User::factory()->create();

        $shipment = Shipment::query()->create([
            'location_id' => $location->id,
            'driver_id' => $actualDriver->id,
            'vehicle_id' => $vehicle->id,
            'shipment_date' => now()->toDateString(),
            'status' => ShipmentStatus::Received,
            'created_by' => $user->id,
            'total_quantity' => 1,
            'total_cost' => 100,
        ]);

        $this->assertSame($actualDriver->id, $shipment->fresh()->driver_id);
        $this->assertNotSame($vehicle->default_driver_id, $shipment->driver_id);
    }

    public function test_fleet_hub_and_select_components_render(): void
    {
        $user = User::factory()->create();
        Driver::factory()->create(['name' => 'Selector Driver']);
        Vehicle::factory()->create(['plate_number' => 'SEL-VEH-01']);

        $this->actingAs($user)
            ->get(route('fleet.index'))
            ->assertOk()
            ->assertSee(__('Drivers & Vehicles'))
            ->assertSee(__('Shipment-ready selectors'))
            ->assertSee('Selector Driver')
            ->assertSee('SEL-VEH-01');
    }

    public function test_driver_and_vehicle_history_includes_chalans_recorded_by_name(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $driver = Driver::factory()->create(['name' => 'Karim Driver', 'phone' => '01711112222']);
        $vehicle = Vehicle::factory()->create(['plate_number' => 'DHAKA-SHP-01']);

        Shipment::query()->create([
            'location_id' => $location->id,
            'driver_id' => null,
            'vehicle_id' => null,
            'driver_name' => 'Karim Driver',
            'driver_phone' => '01711112222',
            'vehicle_registration' => 'DHAKA-SHP-01',
            'shipment_date' => now()->toDateString(),
            'status' => ShipmentStatus::Pending,
            'created_by' => $user->id,
            'total_quantity' => 10,
            'total_cost' => 100,
        ]);

        $this->actingAs($user)
            ->get(route('drivers.show', $driver))
            ->assertOk()
            ->assertSee('DHAKA-SHP-01');

        $this->actingAs($user)
            ->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Karim Driver');
    }

    public function test_driver_with_shipments_is_deactivated_instead_of_deleted(): void
    {
        $user = User::factory()->create();
        $driver = Driver::factory()->create(['is_active' => true]);
        $location = Location::factory()->create();

        Shipment::query()->create([
            'location_id' => $location->id,
            'driver_id' => $driver->id,
            'shipment_date' => now()->toDateString(),
            'status' => ShipmentStatus::Pending,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->delete(route('drivers.destroy', $driver))
            ->assertRedirect(route('drivers.index'));

        $this->assertFalse($driver->fresh()->trashed());
        $this->assertFalse($driver->fresh()->is_active);
    }
}
