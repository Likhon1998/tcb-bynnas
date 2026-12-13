<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\ReportType;
use App\Enums\SaleTransactionType;
use App\Enums\ShipmentStatus;
use App\Enums\WorkType;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerAttendance;
use App\Services\PricingService;
use App\Services\SaleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalSystemWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_business_workflow_security_and_exports(): void
    {
        $owner = User::factory()->create(['name' => 'Owner', 'email' => 'owner@tcb.test']);

        // 1. Create all five locations
        $locations = collect(range(1, 5))->map(function (int $i) use ($owner) {
            $this->actingAs($owner)->post(route('locations.store'), [
                'name' => "Location {$i}",
                'code' => "LOC-{$i}",
                'address' => "Address {$i}",
                'contact_person' => "Manager {$i}",
                'contact_number' => '0170000000'.$i,
                'is_active' => 1,
            ])->assertRedirect();

            return Location::query()->where('code', "LOC-{$i}")->firstOrFail();
        });

        $locationOne = $locations[0];
        $locationTwo = $locations[1];

        // 2. Create products
        $unit = ProductUnit::factory()->create(['name' => 'Bag', 'abbreviation' => 'bag']);
        $category = ProductCategory::factory()->create(['name' => 'Staples']);
        $this->actingAs($owner)->post(route('products.store'), [
            'name' => 'Rice 50kg',
            'sku' => 'RICE-50',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'reorder_level' => 10,
            'is_active' => 1,
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'RICE-50')->firstOrFail();

        // 7. Different prices at two locations
        app(PricingService::class)->setLocationPrice($locationOne->id, $product->id, 120, actor: $owner);
        app(PricingService::class)->setLocationPrice($locationTwo->id, $product->id, 135, actor: $owner);
        app(PricingService::class)->setLocationPrice($locationOne->id, $product->id, 125, actor: $owner, reason: 'Market update');
        $this->assertSame('125.00', app(PricingService::class)->currentSellingPrice($locationOne->id, $product->id));
        $this->assertSame('135.00', app(PricingService::class)->currentSellingPrice($locationTwo->id, $product->id));

        // 3–4. Add shipment to Location 1 — stock stays unchanged until admin approval
        $shipment = app(ShipmentService::class)->create(
            [
                'location_id' => $locationOne->id,
                'shipment_date' => now()->toDateString(),
                'supplier_name' => 'Central Depot',
            ],
            [[
                'product_id' => $product->id,
                'expected_quantity' => 100,
                'received_quantity' => 100,
                'unit_cost' => 80,
            ]],
            [],
            $owner,
        );

        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertSame('0.000', $this->onHand($locationOne->id, $product->id));

        $shipment->photos()->create([
            'image_path' => 'shipments/chalan/workflow.jpg',
            'original_name' => 'workflow.jpg',
            'uploaded_by' => $owner->id,
        ]);
        $shipment = app(ShipmentService::class)->confirmReceiving($shipment->fresh(), $owner);

        $this->assertSame(ShipmentStatus::Received, $shipment->status);

        // 5–6. Location 1 inventory increases; others unchanged
        $this->assertSame('100.000', $this->onHand($locationOne->id, $product->id));
        foreach ($locations->skip(1) as $other) {
            $this->assertSame('0.000', $this->onHand($other->id, $product->id));
        }

        // Duplicate confirmation blocked
        try {
            app(ShipmentService::class)->confirmReceiving($shipment->fresh(), $owner);
            $this->fail('Duplicate shipment confirmation should fail.');
        } catch (\Throwable $e) {
            $this->assertTrue(true);
        }
        $this->assertSame('100.000', $this->onHand($locationOne->id, $product->id));

        // 8. Record workers for a date
        $worker = Worker::factory()->create(['location_id' => $locationOne->id, 'name' => 'Karim']);
        WorkerAttendance::query()->create([
            'worker_id' => $worker->id,
            'location_id' => $locationOne->id,
            'attendance_date' => now()->toDateString(),
            'shift_code' => 'main',
            'status' => AttendanceStatus::Present,
            'work_type' => WorkType::SalesOperations,
            'working_hours' => 8,
            'wage_amount' => 600,
            'recorded_by' => $owner->id,
        ]);

        // 9–10. Sale in Location 1 reduces only that location
        $sale = app(SaleService::class)->create(
            [
                'location_id' => $locationOne->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
                'responsible_employee' => 'Cashier',
            ],
            [['product_id' => $product->id, 'quantity' => 10]],
            $owner,
            confirm: true,
        );

        $this->assertSame('90.000', $this->onHand($locationOne->id, $product->id));
        $this->assertSame('0.000', $this->onHand($locationTwo->id, $product->id));
        $this->assertSame('1250.00', $sale->revenueAmount());

        // 18. Insufficient stock validation
        $oversell = app(SaleService::class)->create(
            [
                'location_id' => $locationOne->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 500]],
            $owner,
        );
        try {
            app(SaleService::class)->confirm($oversell, $owner);
            $this->fail('Oversell should fail.');
        } catch (\Throwable $e) {
            $this->assertTrue(
                str_contains($e->getMessage(), 'Insufficient')
                || str_contains($e->getMessage(), 'পর্যাপ্ত স্টক'),
                $e->getMessage()
            );
        }
        $this->assertSame('90.000', $this->onHand($locationOne->id, $product->id));

        // 11. Cancel sale restores stock
        app(SaleService::class)->cancel($sale->fresh(), $owner);
        $this->assertSame('100.000', $this->onHand($locationOne->id, $product->id));
        $this->assertSame('0.00', $sale->fresh()->revenueAmount());

        // Re-post a sale for revenue checks after cancel
        $sale2 = app(SaleService::class)->create(
            [
                'location_id' => $locationOne->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 5]],
            $owner,
            confirm: true,
        );
        $this->assertSame('95.000', $this->onHand($locationOne->id, $product->id));

        // 12. Distribution reduces stock without sales revenue
        $distribution = app(SaleService::class)->create(
            [
                'location_id' => $locationOne->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Distribution->value,
            ],
            [['product_id' => $product->id, 'quantity' => 4]],
            $owner,
            confirm: true,
        );
        $this->assertSame('91.000', $this->onHand($locationOne->id, $product->id));
        $this->assertSame('0.00', $distribution->revenueAmount());

        // 13. Daily summary
        $this->actingAs($owner)
            ->get(route('daily-summary.index', ['date' => now()->toDateString()]))
            ->assertOk()
            ->assertViewIs('daily-summary.index')
            ->assertSee($locationOne->name);

        // 14–15. Monthly reports + PDF/Excel exports
        $this->actingAs($owner)
            ->get(route('reports.show', [
                ReportType::MonthlySales->value,
                'period' => 'this_month',
            ]))
            ->assertOk()
            ->assertViewIs('reports.show');

        $this->actingAs($owner)
            ->get(route('reports.export.excel', [ReportType::DailySales->value, 'period' => 'today']))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('reports.export.pdf', [ReportType::LocationComparison->value, 'period' => 'today']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($owner)
            ->get(route('daily-summary.export.pdf', ['date' => now()->toDateString()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($owner)
            ->get(route('sales.export.pdf', $sale2))
            ->assertOk();

        // 16. Role and location restrictions
        $manager = User::factory()->locationManager($locationOne->id)->create([
            'email' => 'mgr1@tcb.test',
        ]);
        $salesOp = User::factory()->salesOperator($locationOne->id)->create([
            'email' => 'sales1@tcb.test',
        ]);

        $this->actingAs($manager)->get(route('sales.index'))->assertOk();
        $this->actingAs($manager)->get(route('users.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('locations.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('products.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('products.index'))->assertOk();
        $this->actingAs($manager)->get(route('inventory.show', [$locationTwo, $product]))->assertForbidden();

        $inventory = $this->actingAs($manager)->get(route('inventory.index'));
        $inventory->assertOk();
        $this->assertFalse($inventory->viewData('locations')->contains('id', $locationTwo->id));

        $foreignSale = app(SaleService::class)->create(
            [
                'location_id' => $locationTwo->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 135]],
            $owner,
            // no confirm — location 2 has no stock; draft only
        );

        $this->actingAs($manager)->get(route('sales.show', $foreignSale))->assertForbidden();
        $this->actingAs($salesOp)->get(route('shipments.index'))->assertForbidden();
        $this->actingAs($salesOp)->get(route('sales.index'))->assertOk();

        $this->actingAs($salesOp)->post(route('sales.store'), [
            'location_id' => $locationTwo->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10]],
        ])->assertSessionHasErrors('location_id');

        // Activity logs recorded
        $this->actingAs($owner)->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'owner@tcb.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'shipment.confirmed']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'sale.cancelled']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'price.changed']);

        $this->actingAs($owner)->get(route('activity-logs.index'))->assertOk();
        $this->actingAs($owner)->get(route('settings.index'))->assertOk();
        $this->actingAs($owner)->get(route('users.index'))->assertOk();
        $this->actingAs($owner)->get(route('stock-transfers.index'))->assertOk();
    }

    private function onHand(int $locationId, int $productId): string
    {
        return number_format((float) (LocationInventory::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->value('quantity_on_hand') ?? 0), 3, '.', '');
    }
}
