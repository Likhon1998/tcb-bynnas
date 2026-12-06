<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\PricingService;
use App\Services\SaleService;
use App\Services\StockAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_pricing(): void
    {
        $this->get(route('pricing.index'))->assertRedirect(route('login'));
    }

    public function test_can_set_different_prices_per_location(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Rice']);
        $locationOne = Location::factory()->create(['name' => 'Location 1']);
        $locationTwo = Location::factory()->create(['name' => 'Location 2']);
        $pricing = app(PricingService::class);

        $pricing->setLocationPrice($locationOne->id, $product->id, 100, 80, $user, 'Loc1 setup');
        $pricing->setLocationPrice($locationTwo->id, $product->id, 115, 85, $user, 'Loc2 setup');

        $this->assertSame('100.00', $pricing->currentSellingPrice($locationOne->id, $product->id));
        $this->assertSame('115.00', $pricing->currentSellingPrice($locationTwo->id, $product->id));
        $this->assertNotSame(
            $pricing->currentSellingPrice($locationOne->id, $product->id),
            $pricing->currentSellingPrice($locationTwo->id, $product->id),
        );
    }

    public function test_price_update_writes_history_and_does_not_change_past_sales(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create(['name' => 'Sugar']);
        $pricing = app(PricingService::class);
        $sales = app(SaleService::class);
        $stock = app(StockAdjustmentService::class);

        $pricing->setLocationPrice($location->id, $product->id, 50, actor: $user, reason: 'Initial');
        $stock->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 100],
        ], $user);

        $sale = $sales->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'customer_name' => 'Walk-in',
            ],
            [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            $user,
        );

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'unit_price' => 50,
        ]);

        $pricing->setLocationPrice(
            $location->id,
            $product->id,
            75,
            actor: $user,
            reason: 'Market increase',
            effectiveFrom: now()->toDateString(),
        );

        $this->assertSame('75.00', $pricing->currentSellingPrice($location->id, $product->id));

        $this->assertDatabaseHas('price_histories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'old_selling_price' => 50,
            'new_selling_price' => 75,
            'reason' => 'Market increase',
        ]);

        // Historical sale line remains at the original snapshotted price.
        $this->assertSame(
            '50.00',
            number_format((float) SaleItem::query()->where('sale_id', $sale->id)->value('unit_price'), 2, '.', '')
        );

        $newSale = $sales->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
            ],
            [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            $user,
        );

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $newSale->id,
            'unit_price' => 75,
        ]);
    }

    public function test_pricing_http_flow_and_filters(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create(['name' => 'Depot North']);
        $other = Location::factory()->create(['name' => 'Depot South']);
        $product = Product::factory()->create(['name' => 'Flour']);

        $this->actingAs($user)->post(route('pricing.store'), [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'selling_price' => 42.5,
            'cost_price' => 30,
            'effective_from' => now()->toDateString(),
            'is_active' => '1',
            'reason' => 'HTTP create',
        ])->assertRedirect();

        $this->actingAs($user)
            ->get(route('pricing.index', ['location_id' => $location->id, 'search' => 'Flour']))
            ->assertOk()
            ->assertSee('Flour')
            ->assertSee('42.50')
            ->assertSee('Depot North');

        $price = \App\Models\LocationProductPrice::query()->firstOrFail();

        $this->actingAs($user)->put(route('pricing.update', $price), [
            'selling_price' => 48,
            'cost_price' => 30,
            'effective_from' => now()->toDateString(),
            'is_active' => '1',
            'reason' => 'HTTP update',
        ])->assertRedirect(route('pricing.show', $price));

        $this->assertSame(2, PriceHistory::query()->count());

        $this->actingAs($user)
            ->get(route('pricing.history', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('HTTP update');

        $this->actingAs($user)
            ->get(route('pricing.current', [
                'location_id' => $location->id,
                'product_id' => $product->id,
            ]))
            ->assertOk()
            ->assertJson([
                'selling_price' => '48.00',
                'is_active' => true,
            ]);

        // Other location still has no price — no global fallback.
        $this->assertNull(app(PricingService::class)->currentSellingPrice($other->id, $product->id));
    }

    public function test_sale_confirm_uses_snapshotted_price_not_live_price(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();
        $pricing = app(PricingService::class);
        $sales = app(SaleService::class);

        $pricing->setLocationPrice($location->id, $product->id, 20, actor: $user);
        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 10],
        ], $user);

        $sale = $sales->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
            ],
            [['product_id' => $product->id, 'quantity' => 3]],
            $user,
        );

        $pricing->setLocationPrice($location->id, $product->id, 99, actor: $user, reason: 'After sale draft');

        $sales->confirm($sale, $user);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'unit_price' => 20,
        ]);

        $this->assertDatabaseHas('inventory_transactions', [
            'source_type' => $sale->getMorphClass(),
            'source_id' => $sale->id,
            'unit_price' => 20,
        ]);

        $this->assertSame(
            '7.000',
            number_format((float) LocationInventory::query()
                ->where('location_id', $location->id)
                ->where('product_id', $product->id)
                ->value('quantity_on_hand'), 3, '.', '')
        );
    }

    public function test_inactive_price_is_not_used_for_new_sales(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();
        $pricing = app(PricingService::class);

        $price = $pricing->setLocationPrice($location->id, $product->id, 12, actor: $user);
        $pricing->toggleStatus($price, $user);

        $this->assertNull($pricing->currentSellingPrice($location->id, $product->id));

        $this->expectException(\RuntimeException::class);
        app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
            ],
            [['product_id' => $product->id, 'quantity' => 1]],
            $user,
        );
    }
}
