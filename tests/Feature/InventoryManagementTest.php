<?php

namespace Tests\Feature;

use App\Enums\InventoryTransactionType;
use App\Enums\SaleStatus;
use App\Enums\TransferStatus;
use App\Models\Location;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\InventoryLedgerService;
use App\Services\InventoryService;
use App\Services\ShipmentService;
use App\Services\StockAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_inventory_module(): void
    {
        $this->get(route('inventory.index'))->assertRedirect(route('login'));
        $this->get(route('inventory.ledger'))->assertRedirect(route('login'));
    }

    public function test_closing_stock_formula_matches_on_hand_without_double_counting(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['name' => 'Depot A']);
        $other = Location::factory()->create(['name' => 'Depot B']);
        $product = Product::factory()->create(['name' => 'Rice', 'reorder_level' => 50]);

        $inventory = app(InventoryService::class);
        $adjustments = app(StockAdjustmentService::class);
        $ledger = app(InventoryLedgerService::class);

        $adjustments->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 1000],
        ], $user);

        // Received via shipment-in style posting
        $saleSource = Sale::query()->create([
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'status' => SaleStatus::Draft,
            'subtotal' => 0,
            'discount_amount' => 0,
            'total_amount' => 0,
            'created_by' => $user->id,
        ]);

        $inventory->applyInboundLines(
            $location->id,
            [['product_id' => $product->id, 'quantity' => 200]],
            InventoryTransactionType::ShipmentIn,
            $saleSource,
            $user,
        );

        // Transfer in from other location (other must have stock first)
        $adjustments->recordOpeningStock($other->id, [
            ['product_id' => $product->id, 'quantity' => 500],
        ], $user);

        $transfer = StockTransfer::query()->create([
            'from_location_id' => $other->id,
            'to_location_id' => $location->id,
            'transfer_date' => now()->toDateString(),
            'status' => TransferStatus::Completed,
            'created_by' => $user->id,
        ]);

        $inventory->transferStock(
            $other->id,
            $location->id,
            [['product_id' => $product->id, 'quantity' => 50]],
            $transfer,
            $user,
        );

        // Sold
        $inventory->applyOutboundLines(
            $location->id,
            [['product_id' => $product->id, 'quantity' => 120]],
            InventoryTransactionType::SaleOut,
            $saleSource,
            $user,
        );

        // Distributed
        $inventory->applyOutboundLines(
            $location->id,
            [['product_id' => $product->id, 'quantity' => 80]],
            InventoryTransactionType::DistributionOut,
            $saleSource,
            $user,
        );

        // Damaged
        $adjustments->recordDamage($location->id, [
            ['product_id' => $product->id, 'quantity' => 15],
        ], $user);

        // Wastage
        app(\App\Services\WastageService::class)->record(
            locationId: $location->id,
            lines: [['product_id' => $product->id, 'quantity' => 5]],
            actor: $user,
            reason: \App\Enums\WastageReason::Spoilage,
        );

        // Net adjustments: +30 then -10
        $adjustments->recordAdjustment($location->id, [
            ['product_id' => $product->id, 'quantity_change' => 30],
        ], $user, reason: 'Count gain');

        $adjustments->recordAdjustment($location->id, [
            ['product_id' => $product->id, 'quantity_change' => -10],
        ], $user, reason: 'Count loss');

        // Expected:
        // Opening 1000 + StockIn 50 + Received 200 - Sold 120 - Distributed 80 - Damaged 15 - Wastage 5 + Adj (30-10)
        // = 1000 + 50 + 200 - 120 - 80 - 15 - 5 + 20 = 1050
        $summary = $ledger->periodSummary($location->id, $product->id);

        $this->assertSame('1000.000', $summary['opening']);
        $this->assertSame('50.000', $summary['stock_in']);
        $this->assertSame('200.000', $summary['received']);
        $this->assertSame('120.000', $summary['sold']);
        $this->assertSame('80.000', $summary['distributed']);
        $this->assertSame('15.000', $summary['damaged']);
        $this->assertSame('5.000', $summary['wastage']);
        $this->assertSame('20.000', $summary['adjustments']);
        $this->assertSame('1050.000', $summary['closing_calculated']);
        $this->assertSame('1050.000', $summary['quantity_on_hand']);
        $this->assertTrue($summary['matches_on_hand']);

        // Other location remains independent: 500 - 50 transfer out = 450
        $this->assertSame('450.000', $inventory->quantityOnHand($other->id, $product->id));
        $otherSummary = $ledger->periodSummary($other->id, $product->id);
        $this->assertSame('450.000', $otherSummary['closing_calculated']);
        $this->assertTrue($otherSummary['matches_on_hand']);
    }

    public function test_shipment_confirmation_increases_only_selected_location_stock(): void
    {
        $user = User::factory()->create();
        $locationA = Location::factory()->create();
        $locationB = Location::factory()->create();
        $product = Product::factory()->create();
        app(ShipmentService::class)->create(
            [
                'location_id' => $locationA->id,
                'shipment_date' => now()->toDateString(),
                'driver_name' => 'Trip Driver',
                'vehicle_registration' => 'TRIP-01',
                'responsible_person' => 'Receiver',
            ],
            [['product_id' => $product->id, 'expected_quantity' => 100, 'received_quantity' => 100]],
            [],
            $user,
        );

        $this->assertSame('0.000', app(InventoryService::class)->quantityOnHand($locationA->id, $product->id));

        $created = \App\Models\Shipment::query()->latest('id')->firstOrFail();
        $created->photos()->create([
            'image_path' => 'shipments/chalan/trip.jpg',
            'original_name' => 'trip.jpg',
            'uploaded_by' => $user->id,
        ]);
        app(ShipmentService::class)->confirmReceiving($created->fresh(), $user);

        $this->assertSame('100.000', app(InventoryService::class)->quantityOnHand($locationA->id, $product->id));
        $this->assertSame('0.000', app(InventoryService::class)->quantityOnHand($locationB->id, $product->id));
        $this->assertDatabaseHas('inventory_transactions', [
            'location_id' => $locationA->id,
            'product_id' => $product->id,
            'type' => InventoryTransactionType::ShipmentIn->value,
        ]);
    }

    public function test_negative_stock_blocked_unless_explicitly_authorized(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();
        $service = app(StockAdjustmentService::class);

        $service->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 5],
        ], $user);

        try {
            $service->recordDamage($location->id, [
                ['product_id' => $product->id, 'quantity' => 10],
            ], $user);
            $this->fail('Expected negative stock to be blocked.');
        } catch (RuntimeException $exception) {
            $this->assertTrue(
                str_contains($exception->getMessage(), 'Insufficient stock')
                || str_contains($exception->getMessage(), 'পর্যাপ্ত স্টক'),
                $exception->getMessage()
            );
        }

        $this->assertSame('5.000', app(InventoryService::class)->quantityOnHand($location->id, $product->id));

        $service->recordDamage(
            $location->id,
            [['product_id' => $product->id, 'quantity' => 10]],
            $user,
            allowNegative: true,
        );

        $this->assertSame('-5.000', app(InventoryService::class)->quantityOnHand($location->id, $product->id));
    }

    public function test_inventory_pages_render_and_opening_stock_via_http(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['name' => 'Site One']);
        $product = Product::factory()->create([
            'name' => 'Sugar',
            'reorder_level' => 100,
        ]);

        $this->actingAs($user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertViewIs('inventory.index');

        $this->actingAs($user)->post(route('inventory.opening.store'), [
            'location_id' => $location->id,
            'adjustment_date' => now()->toDateString(),
            'notes' => 'Initial balance',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 40, 'notes' => 'Bags'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 40,
        ]);

        $this->assertDatabaseHas('inventory_transactions', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'type' => InventoryTransactionType::OpeningBalance->value,
        ]);

        $this->actingAs($user)
            ->get(route('inventory.show', [$location, $product]))
            ->assertOk()
            ->assertViewIs('inventory.show')
            ->assertSee('40.000');

        $this->actingAs($user)
            ->get(route('inventory.show', [$location, $product, 'modal' => 1]))
            ->assertOk()
            ->assertViewIs('inventory._detail-modal')
            ->assertSee('40.000')
            ->assertDontSee('<html', false);

        $this->actingAs($user)
            ->get(route('inventory.low-stock'))
            ->assertOk()
            ->assertSee('Sugar');

        $this->actingAs($user)
            ->get(route('inventory.ledger', ['location_id' => $location->id]))
            ->assertOk()
            ->assertViewIs('inventory.ledger');
    }

    public function test_opening_stock_accepts_bosta_pack_and_portion(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['name' => 'Depot']);
        $unit = \App\Models\ProductUnit::factory()->create([
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
        ]);
        $product = Product::factory()->create([
            'name' => 'Atta',
            'product_unit_id' => $unit->id,
            'pack_name' => 'Bosta',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
        ]);

        $this->actingAs($user)->post(route('inventory.opening.store'), [
            'location_id' => $location->id,
            'adjustment_date' => now()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'entry_unit' => 'ctn',
                'entry_qty' => 5,
                'entry_portion_qty' => 20,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 270,
        ]);
    }

    public function test_stock_adjustment_http_creates_ledger_entry(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 100],
        ], $user);

        $this->actingAs($user)->post(route('inventory.adjustments.store'), [
            'location_id' => $location->id,
            'adjustment_date' => now()->toDateString(),
            'mode' => 'adjustment',
            'reason' => 'Cycle count',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 7,
                    'direction' => 'out',
                    'notes' => 'Shrinkage',
                ],
            ],
        ])->assertRedirect();

        $this->assertSame('93.000', app(InventoryService::class)->quantityOnHand($location->id, $product->id));
        $this->assertDatabaseHas('inventory_transactions', [
            'type' => InventoryTransactionType::AdjustmentOut->value,
            'location_id' => $location->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_combined_matrix_keeps_location_columns_independent(): void
    {
        $user = User::factory()->create();
        $locations = Location::factory()->count(3)->create();
        $product = Product::factory()->create(['name' => 'Oil']);
        $adjustments = app(StockAdjustmentService::class);

        $adjustments->recordOpeningStock($locations[0]->id, [['product_id' => $product->id, 'quantity' => 1000]], $user);
        $adjustments->recordOpeningStock($locations[1]->id, [['product_id' => $product->id, 'quantity' => 800]], $user);
        $adjustments->recordOpeningStock($locations[2]->id, [['product_id' => $product->id, 'quantity' => 1200]], $user);

        $matrix = app(InventoryLedgerService::class)->combinedMatrix($locations);

        $row = $matrix['rows']->firstWhere(fn (array $item) => $item['product']->id === $product->id);
        $this->assertNotNull($row);
        $this->assertSame('1000.000', $row['stocks'][$locations[0]->id]);
        $this->assertSame('800.000', $row['stocks'][$locations[1]->id]);
        $this->assertSame('1200.000', $row['stocks'][$locations[2]->id]);
        $this->assertSame('3000.000', $row['total']);
    }
}
