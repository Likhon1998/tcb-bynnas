<?php

namespace Tests\Feature;

use App\Enums\InventoryTransactionType;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_increases_and_decreases_location_stock_atomically(): void
    {
        $user = User::factory()->create();
        $location = Location::query()->create([
            'name' => 'Test Location',
            'code' => 'LOC-TEST',
            'is_active' => true,
        ]);

        $category = ProductCategory::query()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
        ]);

        $unit = ProductUnit::query()->create([
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'name' => 'Test Rice',
            'sku' => 'TEST-RICE-001',
            'default_cost' => 50,
            'reorder_level' => 10,
            'is_active' => true,
        ]);

        $service = app(InventoryService::class);

        $in = $service->adjustStock(
            $location->id,
            $product->id,
            20,
            InventoryTransactionType::AdjustmentIn,
            actor: $user,
        );

        $this->assertSame('20.000', (string) $in->quantity_after);

        $out = $service->adjustStock(
            $location->id,
            $product->id,
            -5,
            InventoryTransactionType::AdjustmentOut,
            actor: $user,
        );

        $this->assertSame('15.000', (string) $out->quantity_after);

        $this->assertDatabaseHas('location_inventories', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 15,
        ]);
    }

    public function test_it_prevents_negative_stock(): void
    {
        $location = Location::query()->create([
            'name' => 'Empty Location',
            'code' => 'LOC-EMPTY',
            'is_active' => true,
        ]);

        $category = ProductCategory::query()->create([
            'name' => 'Cat',
            'slug' => 'cat',
            'is_active' => true,
        ]);

        $unit = ProductUnit::query()->create([
            'name' => 'Piece',
            'abbreviation' => 'pc',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'name' => 'Item',
            'sku' => 'ITEM-001',
            'default_cost' => 10,
            'is_active' => true,
        ]);

        LocationInventory::query()->create([
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 2,
        ]);

        $this->expectException(RuntimeException::class);

        app(InventoryService::class)->adjustStock(
            $location->id,
            $product->id,
            -5,
            InventoryTransactionType::SaleOut,
        );
    }
}
