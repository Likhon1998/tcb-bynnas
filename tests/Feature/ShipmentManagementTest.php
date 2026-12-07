<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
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

    public function test_creating_shipment_receives_and_increases_stock(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();

        $response = $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'arrival_time' => '10:15',
            'driver_name' => 'Karim Driver',
            'driver_phone' => '01711112222',
            'vehicle_registration' => 'DHAKA-SHP-01',
            'vehicle_type' => 'Truck',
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
                    'worker_name' => 'Hasan Loader',
                    'role' => 'Unloading',
                ],
            ],
        ]);

        $shipment = Shipment::query()->first();
        $this->assertNotNull($shipment);
        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(ShipmentStatus::Received, $shipment->status);
        $this->assertNotNull($shipment->inventory_posted_at);
        $this->assertSame($user->id, $shipment->confirmed_by);
        $this->assertNull($shipment->driver_id);
        $this->assertNull($shipment->vehicle_id);
        $this->assertSame('Karim Driver', $shipment->driver_name);
        $this->assertSame('01711112222', $shipment->driver_phone);
        $this->assertSame('DHAKA-SHP-01', $shipment->vehicle_registration);
        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 100,
        ]);
        $this->assertDatabaseCount('inventory_transactions', 1);
        $this->assertDatabaseHas('shipment_workers', [
            'shipment_id' => $shipment->id,
            'worker_id' => null,
            'worker_name' => 'Hasan Loader',
            'role' => 'Unloading',
        ]);
    }

    public function test_confirming_shipment_posts_received_quantity_once(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_name' => 'Karim Driver',
                'vehicle_registration' => 'DHAKA-SHP-01',
                'responsible_person' => 'Site Lead',
            ],
            [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 100,
                    'received_quantity' => 100,
                ],
            ],
            [],
            $user,
            [],
            false,
        );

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
        [$user, $location, $product] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_name' => 'Karim Driver',
                'vehicle_registration' => 'DHAKA-SHP-01',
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

        $this->assertSame(ShipmentStatus::Received, $shipment->status);
        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 40,
        ]);
    }

    public function test_confirmed_shipment_cannot_be_edited(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_name' => 'Karim Driver',
                'vehicle_registration' => 'DHAKA-SHP-01',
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

        $this->expectException(RuntimeException::class);
        $service->update(
            $shipment->fresh(),
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_name' => 'Karim Driver',
                'vehicle_registration' => 'DHAKA-SHP-01',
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
        [$user, $location, $product] = $this->seedShipmentDeps();
        $otherLocation = Location::factory()->create(['name' => 'Other Branch']);

        $service = app(ShipmentService::class);

        $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'driver_name' => 'Karim Driver',
                'vehicle_registration' => 'DHAKA-SHP-01',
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
                'driver_name' => 'Other Driver',
                'vehicle_registration' => 'DHAKA-SHP-02',
                'responsible_person' => 'Beta Lead',
            ],
            [['product_id' => $product->id, 'received_quantity' => 8]],
            [],
            $user,
        );

        $this->actingAs($user)
            ->get(route('shipments.index', [
                'location_id' => $location->id,
                'search' => 'Alpha',
            ]))
            ->assertOk()
            ->assertSee('Alpha Lead')
            ->assertDontSee('Beta Lead');
    }

    public function test_shipment_stores_and_lists_delivery_expenses(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();

        $response = $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'driver_name' => 'Karim Driver',
            'vehicle_registration' => 'DHAKA-SHP-01',
            'responsible_person' => 'Expense Lead',
            'items' => [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 10,
                    'received_quantity' => 10,
                    'unit_cost' => 100,
                ],
            ],
            'expenses' => [
                ['title' => 'Delivery charge', 'amount' => 500, 'notes' => 'Truck fare'],
                ['title' => 'Unloading labour', 'amount' => 200, 'notes' => ''],
                ['title' => '', 'amount' => 50, 'notes' => 'ignored blank'],
            ],
        ]);

        $shipment = Shipment::query()->firstOrFail();
        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertDatabaseCount('shipment_expenses', 2);
        $this->assertEquals('700.00', (string) $shipment->fresh()->expenses_total);
        $this->assertEquals('1700.00', $shipment->fresh()->landedTotal());

        $this->actingAs($user)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Delivery charge')
            ->assertSee('Unloading labour')
            ->assertSee('500.00')
            ->assertSee('200.00');

        $this->actingAs($user)
            ->get(route('shipments.print', $shipment))
            ->assertOk()
            ->assertSee('Delivery charge')
            ->assertSee('700.00');
    }

    public function test_shipment_print_and_detail_views_render(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();
        $service = app(ShipmentService::class);

        $shipment = $service->create(
            [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'arrival_time' => '08:45',
                'driver_name' => 'Karim Driver',
                'vehicle_registration' => 'DHAKA-SHP-01',
                'responsible_person' => 'Print Lead',
            ],
            [['product_id' => $product->id, 'expected_quantity' => 20, 'received_quantity' => 18]],
            [['worker_name' => 'Hasan Loader', 'role' => 'Counting']],
            $user,
            [
                ['title' => 'Delivery charge', 'amount' => 150, 'notes' => 'Gate fee'],
                ['title' => 'Other expense', 'amount' => 50],
            ],
        );

        $this->actingAs($user)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee($shipment->reference_number)
            ->assertSee('Print Lead')
            ->assertSee('Delivery charge')
            ->assertSee(__('Received'));

        $this->actingAs($user)
            ->get(route('shipments.print', $shipment))
            ->assertOk()
            ->assertSee($shipment->reference_number)
            ->assertSee($product->name)
            ->assertSee('Hasan Loader')
            ->assertSee('Other expense');
    }

    /**
     * @return array{0: User, 1: Location, 2: Product}
     */
    private function seedShipmentDeps(): array
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['name' => 'Main Depot']);
        $product = Product::factory()->create(['name' => 'TCB Rice 50kg']);

        return [$user, $location, $product];
    }
}
