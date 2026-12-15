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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ShipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_shipments(): void
    {
        $this->get(route('shipments.index'))->assertRedirect(route('login'));
    }

    public function test_creating_shipment_waits_for_approval_without_changing_stock(): void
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
            'chalan_photos' => [
                UploadedFile::fake()->image('chalan.jpg'),
            ],
        ]);

        $shipment = Shipment::query()->first();
        $this->assertNotNull($shipment);
        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertNull($shipment->inventory_posted_at);
        $this->assertNull($shipment->confirmed_by);
        $this->assertNull($shipment->driver_id);
        $this->assertNull($shipment->vehicle_id);
        $this->assertSame('Karim Driver', $shipment->driver_name);
        $this->assertSame('01711112222', $shipment->driver_phone);
        $this->assertSame('DHAKA-SHP-01', $shipment->vehicle_registration);
        $this->assertDatabaseMissing('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
        ]);
        $this->assertDatabaseCount('inventory_transactions', 0);
        $this->assertDatabaseHas('shipment_workers', [
            'shipment_id' => $shipment->id,
            'worker_id' => null,
            'worker_name' => 'Hasan Loader',
            'role' => 'Unloading',
        ]);
    }

    public function test_admin_approval_adds_checked_quantity_to_inventory(): void
    {
        Storage::fake('public');
        [$admin, $location, $product] = $this->seedShipmentDeps();
        $manager = User::factory()->locationManager($location->id)->create();

        LocationInventory::query()->create([
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 12,
        ]);

        $this->actingAs($manager)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 20,
                    'received_quantity' => 20,
                ],
            ],
            'chalan_photos' => [
                UploadedFile::fake()->image('paper-chalan.jpg'),
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();
        $this->assertSame(ShipmentStatus::Pending, $shipment->fresh()->status);
        $this->assertEquals('12.000', (string) LocationInventory::query()->where('location_id', $location->id)->where('product_id', $product->id)->value('quantity_on_hand'));

        $this->actingAs($manager)
            ->get(route('shipments.confirm', $shipment))
            ->assertForbidden();

        $this->actingAs($manager)
            ->post(route('shipments.confirm.store', $shipment), [
                'checked_against_chalan' => '1',
                'items' => [
                    [
                        'id' => $shipment->items()->first()->id,
                        'received_quantity' => 20,
                    ],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('shipments.confirm', $shipment))
            ->assertOk()
            ->assertSee(__('Products'))
            ->assertSee(__('Live stock'))
            ->assertSee(__('Chalan photo'))
            ->assertSee(__('Approve and add stock'))
            ->assertSee('12.000');

        $this->actingAs($admin)
            ->from(route('shipments.confirm', $shipment))
            ->post(route('shipments.confirm.store', $shipment), [
                'items' => [
                    [
                        'id' => $shipment->items()->first()->id,
                        'received_quantity' => 18,
                    ],
                ],
            ])
            ->assertSessionHasErrors('checked_against_chalan');

        $this->assertDatabaseCount('inventory_transactions', 0);

        $this->actingAs($admin)
            ->from(route('shipments.confirm', $shipment))
            ->post(route('shipments.confirm.store', $shipment), [
                'checked_against_chalan' => '1',
                'items' => [
                    [
                        'id' => $shipment->items()->first()->id,
                        'received_quantity' => 18,
                    ],
                ],
            ])
            ->assertRedirect(route('shipments.show', $shipment));

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::PartiallyReceived, $shipment->status);
        $this->assertNotNull($shipment->inventory_posted_at);
        $this->assertSame($admin->id, $shipment->confirmed_by);
        $this->assertEquals('30.000', (string) LocationInventory::query()->where('location_id', $location->id)->where('product_id', $product->id)->value('quantity_on_hand'));
        $this->assertDatabaseCount('inventory_transactions', 1);
    }

    public function test_admin_can_send_chalan_back_and_manager_can_resubmit(): void
    {
        Storage::fake('public');
        [$admin, $location, $product] = $this->seedShipmentDeps();
        $manager = User::factory()->locationManager($location->id)->create();

        $this->actingAs($manager)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 8,
                    'received_quantity' => 8,
                ],
            ],
            'chalan_photos' => [
                UploadedFile::fake()->image('chalan.jpg'),
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();

        $this->actingAs($manager)
            ->post(route('shipments.reject', $shipment), [
                'rejection_reason' => 'Quantity does not match the paper chalan.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('shipments.reject', $shipment), [
                'rejection_reason' => 'Quantity does not match the paper chalan.',
            ])
            ->assertRedirect(route('shipments.show', $shipment));

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Rejected, $shipment->status);
        $this->assertSame('Quantity does not match the paper chalan.', $shipment->rejection_reason);
        $this->assertDatabaseCount('inventory_transactions', 0);

        $this->actingAs($manager)
            ->put(route('shipments.update', $shipment), [
                'location_id' => $location->id,
                'shipment_date' => now()->toDateString(),
                'items' => [
                    [
                        'product_id' => $product->id,
                        'expected_quantity' => 6,
                        'received_quantity' => 6,
                    ],
                ],
            ])
            ->assertRedirect(route('shipments.show', $shipment));

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertNull($shipment->rejection_reason);
        $this->assertEquals('6.000', (string) $shipment->items()->first()->received_quantity);
        $this->assertDatabaseCount('inventory_transactions', 0);
    }

    public function test_admin_can_approve_without_chalan_photo(): void
    {
        Storage::fake('public');
        [$admin, $location, $product] = $this->seedShipmentDeps();

        $this->actingAs($admin)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'received_quantity' => 5,
                ],
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();
        $this->assertDatabaseCount('shipment_photos', 0);

        $this->actingAs($admin)
            ->from(route('shipments.confirm', $shipment))
            ->post(route('shipments.confirm.store', $shipment), [
                'checked_against_chalan' => '1',
                'items' => [
                    [
                        'id' => $shipment->items()->first()->id,
                        'received_quantity' => 5,
                    ],
                ],
            ])
            ->assertRedirect(route('shipments.show', $shipment))
            ->assertSessionDoesntHaveErrors();

        $shipment->refresh();
        $this->assertNotNull($shipment->inventory_posted_at);
        $this->assertSame($admin->id, $shipment->confirmed_by);
        $this->assertDatabaseCount('inventory_transactions', 1);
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

        $shipment->photos()->create([
            'image_path' => 'shipments/chalan/test.jpg',
            'original_name' => 'test.jpg',
            'uploaded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('shipments.confirm.store', $shipment), [
                'checked_against_chalan' => '1',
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
                'checked_against_chalan' => '1',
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

        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertDatabaseMissing('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
        ]);

        $shipment->photos()->create([
            'image_path' => 'shipments/chalan/full.jpg',
            'original_name' => 'full.jpg',
            'uploaded_by' => $user->id,
        ]);

        $shipment = $service->confirmReceiving($shipment->fresh(), $user);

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

        $shipment->photos()->create([
            'image_path' => 'shipments/chalan/locked.jpg',
            'original_name' => 'locked.jpg',
            'uploaded_by' => $user->id,
        ]);
        $shipment = $service->confirmReceiving($shipment->fresh(), $user);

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
            ->assertSee(__('Waiting for approval'));

        $this->actingAs($user)
            ->get(route('shipments.print', $shipment))
            ->assertOk()
            ->assertSee($shipment->reference_number)
            ->assertSee($product->name)
            ->assertSee('Hasan Loader')
            ->assertSee('Other expense');
    }

    public function test_create_shipment_form_shows_chalan_photo_upload(): void
    {
        [$user] = $this->seedShipmentDeps();

        $this->actingAs($user)
            ->get(route('shipments.create'))
            ->assertOk()
            ->assertSee(__('Chalan photo'))
            ->assertSee(__('Upload chalan photo'))
            ->assertSee(__('Optional. Upload a photo of the paper chalan for reference.'));
    }

    public function test_blank_expense_placeholders_are_not_saved(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();

        $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'entry_qty' => 2,
                    'entry_unit' => 'ctn',
                ],
            ],
            'expenses' => [
                ['title' => 'Delivery charge', 'amount' => '', 'notes' => ''],
                ['title' => '', 'amount' => '', 'notes' => ''],
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();
        $this->assertDatabaseCount('shipment_expenses', 0);
        $this->assertSame(0, $shipment->expenses()->count());
    }

    public function test_shipment_can_store_chalan_photo(): void
    {
        Storage::fake('public');
        [$user, $location, $product] = $this->seedShipmentDeps();

        $response = $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'driver_name' => 'Karim Driver',
            'vehicle_registration' => 'DHAKA-SHP-01',
            'items' => [
                [
                    'product_id' => $product->id,
                    'expected_quantity' => 10,
                    'received_quantity' => 10,
                ],
            ],
            'chalan_photos' => [
                UploadedFile::fake()->image('chalan.jpg'),
            ],
        ]);

        $shipment = Shipment::query()->firstOrFail();
        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertDatabaseCount('shipment_photos', 1);
        $path = \App\Models\ShipmentPhoto::query()->value('image_path');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($user)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee(__('Chalan photo'))
            ->assertSee($path, false);
    }

    public function test_chalan_photo_can_be_added_after_shipment_is_saved(): void
    {
        Storage::fake('public');
        [$user, $location, $product] = $this->seedShipmentDeps();

        $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'received_quantity' => 6,
                ],
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();

        $this->actingAs($user)->post(route('shipments.photos.store', $shipment), [
            'chalan_photos' => [
                UploadedFile::fake()->image('paper-chalan.png'),
            ],
        ])->assertRedirect(route('shipments.show', $shipment));

        $this->assertDatabaseCount('shipment_photos', 1);
        $this->assertDatabaseHas('shipment_photos', [
            'shipment_id' => $shipment->id,
            'original_name' => 'paper-chalan.png',
        ]);
    }

    public function test_pack_entry_quantity_is_converted_to_base_stock_units(): void
    {
        Storage::fake('public');
        [$user, $location, $product] = $this->seedShipmentDeps();
        $product->update([
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
            'pack_name' => 'Bosta',
        ]);

        $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'driver_name' => 'Karim Driver',
            'vehicle_registration' => 'DHAKA-PACK-01',
            'items' => [
                [
                    'product_id' => $product->id,
                    'entry_qty' => 2,
                    'entry_unit' => 'ctn',
                    'received_quantity' => 2,
                ],
            ],
            'chalan_photos' => [
                UploadedFile::fake()->image('chalan.jpg'),
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();
        $this->assertEquals('100.000', (string) $shipment->items()->first()->received_quantity);
        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
    }

    public function test_chalan_accepts_bosta_plus_portion_kg(): void
    {
        Storage::fake('public');
        [$user, $location, $product] = $this->seedShipmentDeps();
        $product->update([
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
            'pack_name' => 'Bosta',
        ]);

        $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'driver_name' => 'Karim Driver',
            'vehicle_registration' => 'DHAKA-PACK-02',
            'items' => [
                [
                    'product_id' => $product->id,
                    'entry_qty' => 5,
                    'entry_portion_qty' => 20,
                    'entry_unit' => 'ctn',
                    'received_quantity' => 1,
                ],
            ],
            'chalan_photos' => [
                UploadedFile::fake()->image('chalan.jpg'),
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->latest('id')->firstOrFail();
        $this->assertEquals('270.000', (string) $shipment->items()->first()->received_quantity);
    }

    public function test_later_chalan_photo_requires_a_file(): void
    {
        [$user, $location, $product] = $this->seedShipmentDeps();

        $this->actingAs($user)->post(route('shipments.store'), [
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'received_quantity' => 4,
                ],
            ],
        ])->assertRedirect();

        $shipment = Shipment::query()->firstOrFail();

        $this->actingAs($user)
            ->from(route('shipments.show', $shipment))
            ->post(route('shipments.photos.store', $shipment), [])
            ->assertRedirect(route('shipments.show', $shipment))
            ->assertSessionHasErrors('chalan_photos');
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
