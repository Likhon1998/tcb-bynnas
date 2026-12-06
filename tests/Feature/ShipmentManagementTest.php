<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Driver;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Worker;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ShipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_shipments(): void
    {
        $this->get(route('shipments.index'))->assertRedirect(route('login'));
    }

    public function test_creating_shipment_does_not_increase_stock(): void
    {
        [$user, $location, $product, $driver, $vehicle, $worker] = $this->seedShipmentDeps();

        $response = $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'arrival_time' => '10:15',
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'responsible_person' => 'Rahim Supervisor',
            'notes' => 'Morning arrival',
            'items' => [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 100,
                    'received_quantity' => 100,
                    'notes' => 'Full bags',
                ],
            ],
            'workers' => [
                [
                    'worker_id' => $worker->id,
                    'role' => 'Unloading',
                ],
            ],
        ]);

        $shipment = Shipment::query()->first();
        $this->assertNotNull($shipment);
        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertNull($shipment->inventory_posted_at);
        $this->assertSame($driver->name, $shipment->driver_name);
        $this->assertSame($driver->phone, $shipment->driver_phone);
        $this->assertSame($vehicle->plate_number, $shipment->vehicle_registration);
        $this->assertDatabaseCount('location_inventories', 0);
        $this->assertDatabaseCount('inventory_transactions', 0);
        $this->assertDatabaseHas('shipment_workers', [
            'shipment_id' => $shipment->id,
            'worker_id' => $worker->id,
            'worker_name' => $worker->name,
            'role' => 'Unloading',
        ]);
    }

    public function test_confirming_shipment_posts_received_quantity_once(): void
    {
        [$user, $location, $product, $driver, $vehicle] = $this->seedShipmentDeps();

        $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'responsible_person' => 'Site Lead',
            'items' => [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 100,
                    'received_quantity' => 100,
                ],
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->with('items')->firstOrFail();

        $this->actingAs($user)
            ->post(route('shipments.confirm.store', $shipment), [
                'items' => [
                    [
                        'id' => $shipment->items->first()->id,
                        'received_quantity' => 85,
                    ],
                ],
            ])
            ->assertRedirect(route('shipments.show', $shipment));

        $shipment->refresh();

        $this->assertSame(ShipmentStatus::PartiallyReceived, $shipment->status);
        $this->assertNotNull($shipment->inventory_posted_at);
        $this->assertSame($user->id, $shipment->confirmed_by);
        $this->assertEquals('85.000', (string) $shipment->items()->first()->received_quantity);

        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 85,
        ]);

        $this->assertDatabaseCount('inventory_transactions', 1);

        $this->actingAs($user)
            ->post(route('shipments.confirm.store', $shipment), [
                'items' => [
                    [
                        'id' => $shipment->items()->first()->id,
                        'received_quantity' => 85,
                    ],
                ],
            ])
            ->assertRedirect(route('shipments.show', $shipment))
            ->assertSessionHasErrors('confirm');

        $this->assertDatabaseCount('inventory_transactions', 1);
        $this->assertEquals(
            '85.000',
            (string) LocationInventory::query()
                ->where('location_id', $location->id)
                ->where('product_id', $product->id)
                ->value('quantity_on_hand')
        );
    }

    public function test_full_receive_marks_shipment_received(): void
    {
        [$user, $location, $product, $driver, $vehicle] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'responsible_person' => 'Lead',
            ],
            [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 40,
                    'received_quantity' => 40,
                ],
            ],
            [],
            $user,
        );

        $confirmed = $service->confirmReceiving($shipment, $user);

        $this->assertSame(ShipmentStatus::Received, $confirmed->status);
        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 40,
        ]);
    }

    public function test_confirmed_shipment_cannot_be_edited(): void
    {
        [$user, $location, $product, $driver, $vehicle] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
            ],
            [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 10,
                    'received_quantity' => 10,
                ],
            ],
            [],
            $user,
        );

        $service->confirmReceiving($shipment, $user);

        $this->expectException(RuntimeException::class);
        $service->update(
            $shipment->fresh(),
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
            ],
            [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 12,
                    'received_quantity' => 12,
                ],
            ],
            [],
            $user,
        );
    }

    public function test_shipments_can_be_filtered(): void
    {
        [$user, $location, $product, $driver, $vehicle] = $this->seedShipmentDeps();
        $otherLocation = Location::factory()->create(['name' => 'Other Branch']);
        $otherDriver = Driver::factory()->create(['name' => 'Other Driver']);

        $service = app(ShipmentService::class);

        $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'responsible_person' => 'Alpha Lead',
            ],
            [['product_id' => $product->id, 'received_quantity' => 5]],
            [],
            $user,
        );

        $service->create(
            [
                'location_id' => $otherLocation->id,
                'shipment_date' => now()->subDay()->toDateString(),
                'driver_id' => $otherDriver->id,
                'vehicle_id' => $vehicle->id,
                'responsible_person' => 'Beta Lead',
            ],
            [['product_id' => $product->id, 'received_quantity' => 8]],
            [],
            $user,
        );

        $this->actingAs($user)
            ->get(route('shipments.index', [
                'location_id' => $location->id,
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'search' => 'Alpha',
            ]))
            ->assertOk()
            ->assertSee('Alpha Lead')
            ->assertDontSee('Beta Lead');
    }

    public function test_shipment_print_and_detail_views_render(): void
    {
        [$user, $location, $product, $driver, $vehicle, $worker] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'arrival_time' => '08:45',
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'responsible_person' => 'Print Lead',
            ],
            [['product_id' => $product->id, 'expected_quantity' => 20, 'received_quantity' => 18]],
            [['worker_id' => $worker->id, 'role' => 'Counting']],
            $user,
        );

        $this->actingAs($user)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee($shipment->reference_number)
            ->assertSee('Print Lead')
            ->assertSee('Confirm Receiving');

        $this->actingAs($user)
            ->get(route('shipments.print', $shipment))
            ->assertOk()
            ->assertSee($shipment->reference_number)
            ->assertSee($product->name)
            ->assertSee($worker->name);
    }

    /**
     * @return array{0: User, 1: Location, 2: Product, 3: Driver, 4: Vehicle, 5: Worker}
     */
    private function seedShipmentDeps(): array
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['name' => 'Main Depot']);
        $product = Product::factory()->create(['name' => 'TCB Rice 50kg']);
        $driver = Driver::factory()->create(['name' => 'Karim Driver', 'phone' => '01711112222']);
        $vehicle = Vehicle::factory()->create([
            'plate_number' => 'DHAKA-SHP-01',
            'type' => 'Truck',
            'default_driver_id' => $driver->id,
        ]);
        $worker = Worker::factory()->create([
            'location_id' => $location->id,
            'name' => 'Hasan Loader',
            'position' => 'Loader',
        ]);

        return [$user, $location, $product, $driver, $vehicle, $worker];
    }
}
