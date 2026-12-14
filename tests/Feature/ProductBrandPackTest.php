<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\User;
use App\Support\QuantityMeasure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBrandPackTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_category_name_is_not_created_twice(): void
    {
        $user = User::factory()->create();
        $existing = ProductCategory::factory()->create(['name' => 'Grocery']);

        $this->actingAs($user)
            ->postJson(route('product-categories.store'), [
                'name' => 'grocery',
                'is_active' => '1',
            ])
            ->assertOk()
            ->assertJsonPath('category.id', $existing->id)
            ->assertJsonPath('category.name', 'Grocery');

        $this->assertDatabaseCount('product_categories', 1);
    }

    public function test_duplicate_brand_name_is_not_created_twice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('product-brands.store'), [
            'name' => 'Fresh',
            'is_active' => '1',
        ])->assertCreated();

        $this->actingAs($user)->postJson(route('product-brands.store'), [
            'name' => 'fresh',
            'is_active' => '1',
        ])->assertOk()
            ->assertJsonPath('brand.name', 'Fresh');

        $this->assertSame(1, ProductBrand::query()->whereRaw('LOWER(name) = ?', ['fresh'])->count());

        $this->actingAs($user)->from(route('product-brands.index'))
            ->post(route('product-brands.store'), [
                'name' => 'Fresh',
                'is_active' => '1',
            ])
            ->assertRedirect(route('product-brands.index'))
            ->assertSessionHasErrors('name');
    }

    public function test_user_can_create_brand_and_assign_it_to_product(): void
    {
        $user = User::factory()->create();
        $category = ProductCategory::factory()->create();
        $unit = ProductUnit::factory()->create(['abbreviation' => 'kg']);

        $this->actingAs($user)->post(route('product-brands.store'), [
            'name' => 'Rupchanda',
            'is_active' => '1',
        ])->assertRedirect();

        $brand = ProductBrand::query()->where('name', 'Rupchanda')->first();
        $this->assertNotNull($brand);

        $this->actingAs($user)->postJson(route('product-brands.store'), [
            'name' => 'Teer',
            'is_active' => '1',
        ])->assertCreated()
            ->assertJsonPath('brand.name', 'Teer');

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Rupchanda Oil 1kg × 6',
            'sku' => 'PRD-OIL-RUP-1KG6',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'product_brand_id' => $brand->id,
            'pack_name' => 'Carton',
            'piece_name' => 'Bottle',
            'pieces_per_carton' => 6,
            'base_qty_per_piece' => 1,
            'reorder_level' => 20,
            'is_active' => '1',
        ]);

        $product = Product::query()->where('sku', 'PRD-OIL-RUP-1KG6')->first();

        $this->assertNotNull($product);
        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'product_brand_id' => $brand->id,
            'pack_name' => 'Carton',
            'piece_name' => 'Bottle',
            'pieces_per_carton' => 6,
            'base_qty_per_piece' => 1,
        ]);
        $this->assertSame(__('1 :pack = :count :inner × :qty :unit = :total :unit', [
            'pack' => 'Carton',
            'count' => 6,
            'inner' => 'Bottle',
            'qty' => '1.000',
            'unit' => 'kg',
            'total' => '6.000',
        ]), $product->load('unit')->packSummary());
    }

    public function test_pack_conversion_converts_carton_and_piece_to_base_quantity(): void
    {
        $unit = ProductUnit::factory()->create(['abbreviation' => 'kg']);
        $product = Product::factory()->create([
            'product_unit_id' => $unit->id,
            'pack_name' => 'Carton',
            'pieces_per_carton' => 6,
            'base_qty_per_piece' => 1,
        ]);
        $product->load('unit');

        $this->assertSame('6.000', QuantityMeasure::toBaseQuantityForProduct(1, 'ctn', $product));
        $this->assertSame('1.000', QuantityMeasure::toBaseQuantityForProduct(1, 'piece', $product));
        $this->assertSame('12.000', QuantityMeasure::toBaseQuantityForProduct(2, 'ctn', $product));

        $oil = Product::factory()->create([
            'product_unit_id' => $unit->id,
            'pack_name' => 'Carton',
            'pieces_per_carton' => 4,
            'base_qty_per_piece' => 5,
        ]);
        $oil->load('unit');

        $this->assertSame('20.000', QuantityMeasure::toBaseQuantityForProduct(1, 'ctn', $oil));
        $this->assertSame('5.000', QuantityMeasure::toBaseQuantityForProduct(1, 'piece', $oil));

        $keys = collect(QuantityMeasure::optionsForProduct($oil))->pluck('key')->all();
        $this->assertSame('piece', $keys[0]);
        $this->assertContains('kg', $keys);
        $this->assertNotContains('ctn', $keys);

        $bosta = Product::factory()->create([
            'product_unit_id' => $unit->id,
            'pack_name' => 'Bosta',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
        ])->load('unit');
        $bostaKeys = collect(QuantityMeasure::optionsForProduct($bosta))->pluck('key')->all();
        $this->assertSame('ctn', $bostaKeys[0]);
        $this->assertContains('kg', $bostaKeys);
        $this->assertNotContains('piece', $bostaKeys);
    }

    public function test_pack_name_can_be_bosta_or_packet(): void
    {
        $user = User::factory()->create();
        $category = ProductCategory::factory()->create();
        $unit = ProductUnit::factory()->create(['abbreviation' => 'kg']);

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Nazirshail Rice',
            'sku' => 'PRD-RICE-BOSTA',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'pack_name' => 'Bosta',
            'piece_name' => 'Bottle',
            'pieces_per_carton' => 12,
            'base_qty_per_piece' => 50,
            'default_selling_price' => 80,
            'tracks_expiry' => '0',
            'reorder_level' => 10,
            'is_active' => '1',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'PRD-RICE-BOSTA')->firstOrFail();
        $this->assertSame('Bosta', $product->pack_name);
        $this->assertSame(1, (int) $product->pieces_per_carton);
        $this->assertNull($product->piece_name);
        $this->assertSame(__('1 :pack = :total :unit', [
            'pack' => 'Bosta',
            'total' => '50.000',
            'unit' => 'kg',
        ]), $product->load('unit')->packSummary());
        $this->assertSame('50.000', QuantityMeasure::toBaseQuantityForProduct(1, 'ctn', $product));

        $label = collect(QuantityMeasure::optionsForProduct($product))->firstWhere('key', 'ctn')['label'] ?? '';
        $this->assertStringContainsString('Bosta', $label);

        $bottle = Product::factory()->create([
            'product_unit_id' => ProductUnit::factory()->create(['abbreviation' => 'L'])->id,
            'pack_name' => 'Bottle',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 5,
        ])->load('unit');

        $this->assertSame(__('1 :pack = :total :unit', [
            'pack' => 'Bottle',
            'total' => '5.000',
            'unit' => $bottle->unit?->abbreviation,
        ]), $bottle->packSummary());
    }

    public function test_brands_index_is_accessible(): void
    {
        $user = User::factory()->create();
        ProductBrand::factory()->create(['name' => 'Fresh']);

        $this->actingAs($user)
            ->get(route('product-brands.index'))
            ->assertOk()
            ->assertSee('Fresh');
    }

    public function test_stock_breakdown_shows_carton_and_bottle_totals(): void
    {
        $liter = ProductUnit::factory()->create(['abbreviation' => 'L']);
        $oil = Product::factory()->create([
            'product_unit_id' => $liter->id,
            'pack_name' => 'Carton',
            'piece_name' => 'Bottle',
            'pieces_per_carton' => 12,
            'base_qty_per_piece' => 1,
        ])->load('unit');

        $unit = $oil->unit?->abbreviation;
        $this->assertSame('2 Carton + 3 Bottle · 27.000 '.$unit, $oil->formatStockBreakdown(27));
        $this->assertSame('0.000 '.$unit, $oil->formatStockBreakdown(0));
        $this->assertSame(2, $oil->stockBreakdown(27)['packs']);
        $this->assertSame(3, $oil->stockBreakdown(27)['pieces']);

        $bottle = Product::factory()->create([
            'product_unit_id' => $liter->id,
            'pack_name' => 'Bottle',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 5,
        ])->load('unit');

        $this->assertSame('4 Bottle · 20.000 '.$bottle->unit?->abbreviation, $bottle->formatStockBreakdown(20));

        $kg = ProductUnit::factory()->create(['abbreviation' => 'kg']);
        $bosta = Product::factory()->create([
            'product_unit_id' => $kg->id,
            'pack_name' => 'Bosta',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 50,
        ])->load('unit');

        $this->assertSame('2 Bosta + 20.000 '.$bosta->unit?->abbreviation.' · 120.000 '.$bosta->unit?->abbreviation, $bosta->formatStockBreakdown(120));
        $this->assertSame('0.000 '.$bosta->unit?->abbreviation, $bosta->formatStockBreakdown(0));
    }
}
