<?php

namespace Tests\Feature;

use App\Enums\ReportType;
use App\Enums\SaleTransactionType;
use App\Models\Location;
use App\Models\LocationProductPrice;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\User;
use App\Services\PricingService;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSellingPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_selling_price_is_saved_and_used_for_daily_sales_amount(): void
    {
        $user = User::factory()->create();
        $category = ProductCategory::factory()->create();
        $unit = ProductUnit::factory()->create();
        $location = Location::factory()->create(['is_active' => true]);

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Priced Rice',
            'sku' => 'PRD-PRICE-01',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'default_selling_price' => 55.5,
            'reorder_level' => 5,
            'is_active' => '1',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'PRD-PRICE-01')->firstOrFail();

        $this->assertSame('55.50', number_format((float) $product->default_selling_price, 2, '.', ''));
        $this->assertDatabaseHas('location_product_prices', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'selling_price' => 55.5,
        ]);
        $this->assertSame('55.50', app(PricingService::class)->resolvedSellingPrice($location->id, $product->id));

        $this->actingAs($user)
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee(__('Selling price'));

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 20],
        ], $user);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 2]],
            $user,
            confirm: true,
        );

        $this->assertSame('111.00', number_format((float) $sale->total_amount, 2, '.', ''));

        $this->actingAs($user)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee(__('Sold amount'))
            ->assertSee('111.00');

        $report = app(ReportService::class)->build(ReportType::DailySalesAmount, [
            'period' => 'today',
        ]);

        $this->assertSame(['Date', 'Location', 'Transactions', 'Qty Sold', 'Sales Amount'], $report['columns']);
        $this->assertSame('111.00', $report['summary']['sales_amount']);
        $this->assertSame(now()->toDateString(), $report['rows'][0][0]);

        $this->actingAs($user)
            ->get(route('reports.show', ReportType::DailySalesAmount->value))
            ->assertOk()
            ->assertSee(__('Daily Sales Amount Report'))
            ->assertSee('111.00');
    }

    public function test_sale_uses_catalog_price_when_location_price_is_missing(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create([
            'default_selling_price' => 30,
        ]);

        $this->assertNull(app(PricingService::class)->currentSellingPrice($location->id, $product->id));
        $this->assertSame('30.00', app(PricingService::class)->resolvedSellingPrice($location->id, $product->id));

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 8],
        ], $user);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 3]],
            $user,
            confirm: true,
        );

        $this->assertSame('90.00', number_format((float) $sale->total_amount, 2, '.', ''));
        $this->assertSame(0, LocationProductPrice::query()->where('product_id', $product->id)->count());
    }

    public function test_pack_selling_price_is_used_when_selling_whole_bosta(): void
    {
        $user = User::factory()->create();
        $category = ProductCategory::factory()->create();
        $unit = ProductUnit::factory()->create([
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
        ]);
        $location = Location::factory()->create(['is_active' => true]);

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Basmoti Chal',
            'sku' => 'PRD-PACK-01',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'pack_name' => 'Bosta',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
            'default_selling_price' => 80,
            'default_pack_selling_price' => 3500,
            'reorder_level' => 5,
            'tracks_expiry' => '0',
            'is_active' => '1',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'PRD-PACK-01')->firstOrFail();
        $this->assertSame('3500.00', number_format((float) $product->default_pack_selling_price, 2, '.', ''));
        $this->assertSame('3500.00', $product->resolvedPackSellingPrice());

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 100],
        ], $user);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'confirm' => '1',
            'items' => [[
                'product_id' => $product->id,
                'entry_unit' => 'ctn',
                'entry_qty' => 1,
                'unit_price' => 3500,
            ]],
        ]);

        $response->assertRedirect();

        $sale = \App\Models\Sale::query()->latest('id')->firstOrFail();
        $item = $sale->items()->firstOrFail();

        $this->assertSame('50.000', number_format((float) $item->quantity, 3, '.', ''));
        $this->assertSame('70.0000', number_format((float) $item->unit_price, 4, '.', ''));
        $this->assertSame('3500.00', number_format((float) $sale->total_amount, 2, '.', ''));
    }

    public function test_oil_carton_sells_by_bottle_not_carton(): void
    {
        $user = User::factory()->create();
        $unit = ProductUnit::factory()->create([
            'name' => 'Liter',
            'abbreviation' => 'L',
        ]);
        $location = Location::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'product_unit_id' => $unit->id,
            'pack_name' => 'Carton',
            'piece_name' => 'Bottle',
            'pieces_per_carton' => 12,
            'base_qty_per_piece' => 1,
            'default_selling_price' => 120,
            'default_pack_selling_price' => 150,
        ]);

        $options = \App\Support\QuantityMeasure::optionsForProduct($product);
        $keys = collect($options)->pluck('key')->all();

        $this->assertSame('piece', $keys[0]);
        $this->assertContains('l', $keys);
        $this->assertNotContains('ctn', $keys);
        $this->assertSame('150.00', $product->resolvedPieceSellingPrice());

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 24],
        ], $user);

        $this->actingAs($user)->post(route('sales.store'), [
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'confirm' => '1',
            'items' => [[
                'product_id' => $product->id,
                'entry_unit' => 'piece',
                'entry_qty' => 2,
                'unit_price' => 150,
            ]],
        ])->assertRedirect();

        $sale = \App\Models\Sale::query()->latest('id')->firstOrFail();
        $item = $sale->items()->firstOrFail();
        $this->assertSame('2.000', number_format((float) $item->quantity, 3, '.', ''));
        $this->assertSame('150.0000', number_format((float) $item->unit_price, 4, '.', ''));
        $this->assertSame('300.00', number_format((float) $sale->total_amount, 2, '.', ''));
    }

    public function test_whole_bosta_count_converts_without_decimal_drift(): void
    {
        $user = User::factory()->create();
        $unit = ProductUnit::factory()->create([
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
        ]);
        $location = Location::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'product_unit_id' => $unit->id,
            'pack_name' => 'Bosta',
            'piece_name' => 'Bosta',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
            'default_selling_price' => 70,
            'default_pack_selling_price' => 3500,
        ]);

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 10000],
        ], $user);

        $this->actingAs($user)->post(route('sales.store'), [
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'confirm' => '1',
            'items' => [[
                'product_id' => $product->id,
                'entry_unit' => 'ctn',
                'entry_qty' => 166,
                'unit_price' => 3500,
            ]],
        ])->assertRedirect();

        $sale = \App\Models\Sale::query()->latest('id')->firstOrFail();
        $item = $sale->items()->firstOrFail();

        $this->assertSame('8300.000', number_format((float) $item->quantity, 3, '.', ''));
        $loaded = $product->fresh()->load('unit');
        $this->assertSame('166 '.__('Bosta').' · 8300 kg', $loaded->formatStockBreakdown($item->quantity));
        $this->assertSame('166 '.__('Bosta'), $loaded->stockDisplay($item->quantity)['primary']);
        $this->assertSame('581000.00', number_format((float) $sale->total_amount, 2, '.', ''));
    }

    public function test_piece_product_catalog_list_shows_pack_selling_price(): void
    {
        $user = User::factory()->create();
        $category = ProductCategory::factory()->create(['name' => 'soap']);
        $unit = ProductUnit::factory()->create([
            'name' => 'Piece',
            'abbreviation' => 'pis',
        ]);

        $product = Product::factory()->create([
            'name' => 'VIM BAR',
            'sku' => 'PRD-VIM-BAR',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'pack_name' => 'Carton',
            'piece_name' => 'Piece',
            'pieces_per_carton' => 109,
            'base_qty_per_piece' => 1,
            'default_selling_price' => 0,
            'default_pack_selling_price' => 25,
            'is_active' => true,
        ])->load('unit');

        $this->assertSame('25.00', $product->resolvedPrimarySellPrice());
        $this->assertSame('25.00', $product->catalogSellPriceDisplay());
        $this->assertSame('25.00', app(PricingService::class)->resolvedSellingPrice(
            Location::factory()->create(['is_active' => true])->id,
            $product->id,
        ));

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('VIM BAR')
            ->assertSee('25.00')
            ->assertDontSee('>0.00</', false);
    }

    public function test_sale_accepts_bosta_plus_portion_kg(): void
    {
        $user = User::factory()->create();
        $unit = ProductUnit::factory()->create([
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
        ]);
        $location = Location::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'product_unit_id' => $unit->id,
            'pack_name' => 'Bosta',
            'piece_name' => 'Bosta',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
            'default_selling_price' => 70,
            'default_pack_selling_price' => 3500,
        ]);

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 500],
        ], $user);

        $this->actingAs($user)->post(route('sales.store'), [
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'confirm' => '1',
            'items' => [[
                'product_id' => $product->id,
                'entry_unit' => 'ctn',
                'entry_qty' => 5,
                'entry_portion_qty' => 20,
                'unit_price' => 3500,
            ]],
        ])->assertRedirect();

        $sale = \App\Models\Sale::query()->latest('id')->firstOrFail();
        $item = $sale->items()->firstOrFail();

        $this->assertSame('270.000', number_format((float) $item->quantity, 3, '.', ''));
        $this->assertSame('5 '.__('Bosta').' + 20 kg · 270 kg', $product->fresh()->load('unit')->formatStockBreakdown($item->quantity));
        $this->assertSame('18900.00', number_format((float) $sale->total_amount, 2, '.', ''));
    }
}
