<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_products(): void
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_view_product_listing(): void
    {
        $user = User::factory()->create();
        Product::factory()->count(2)->create();

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee(__('Products'));
    }

    public function test_creating_product_does_not_create_inventory(): void
    {
        $user = User::factory()->create();
        $category = ProductCategory::factory()->create();
        $unit = ProductUnit::factory()->create();
        Location::factory()->count(2)->create();

        $response = $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Fresh Atta',
            'sku' => 'PRD-ATTA-01',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'description' => 'Central catalog item',
            'reorder_level' => 20,
            'is_active' => '1',
        ]);

        $product = Product::query()->where('sku', 'PRD-ATTA-01')->first();

        $this->assertNotNull($product);
        $response->assertRedirect(route('products.show', $product));
        $this->assertSame(0, LocationInventory::query()->where('product_id', $product->id)->count());
    }

    public function test_editing_product_does_not_modify_inventory(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Old Product',
            'sku' => 'PRD-OLD-01',
        ]);
        $location = Location::factory()->create();

        LocationInventory::query()->create([
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 42.5,
        ]);

        $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'Renamed Product',
            'sku' => 'PRD-OLD-01',
            'product_category_id' => $product->product_category_id,
            'product_unit_id' => $product->product_unit_id,
            'description' => 'Updated info only',
            'reorder_level' => 15,
            'is_active' => '1',
        ])->assertRedirect(route('products.show', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Renamed Product',
            'reorder_level' => 15,
        ]);

        $this->assertDatabaseHas('location_inventories', [
            'product_id' => $product->id,
            'location_id' => $location->id,
            'quantity_on_hand' => 42.5,
        ]);
    }

    public function test_product_details_show_location_inventory_overview(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Overview Rice']);
        $location = Location::factory()->create(['name' => 'TCB Overview Site']);

        LocationInventory::query()->create([
            'location_id' => $location->id,
            'product_id' => $product->id,
            'quantity_on_hand' => 12,
        ]);

        $this->actingAs($user)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Overview Rice')
            ->assertSee('TCB Overview Site')
            ->assertSee('12.000');
    }

    public function test_products_can_be_searched_and_filtered_by_category(): void
    {
        $user = User::factory()->create();
        $categoryA = ProductCategory::factory()->create(['name' => 'Grains']);
        $categoryB = ProductCategory::factory()->create(['name' => 'Oils']);

        Product::factory()->create([
            'name' => 'Premium Rice',
            'sku' => 'PRD-RICE-X',
            'product_category_id' => $categoryA->id,
            'is_active' => true,
        ]);

        Product::factory()->create([
            'name' => 'Soy Oil',
            'sku' => 'PRD-OIL-X',
            'product_category_id' => $categoryB->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('products.index', [
                'search' => 'Rice',
                'category' => $categoryA->id,
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSee('Premium Rice')
            ->assertDontSee('Soy Oil');
    }

    public function test_user_can_deactivate_and_soft_delete_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->patch(route('products.toggle-status', $product))
            ->assertRedirect();

        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($user)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_categories_and_units_are_dynamically_manageable(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('product-categories.store'), [
            'name' => 'Spices',
            'description' => 'Spice items',
            'sort_order' => 3,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('product_categories', ['name' => 'Spices']);

        $this->actingAs($user)->post(route('product-units.store'), [
            'name' => 'Packet',
            'abbreviation' => 'pkt',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('product_units', [
            'name' => 'Packet',
            'abbreviation' => 'pkt',
        ]);

        ProductUnit::factory()->create(['name' => 'Kilogram', 'abbreviation' => 'kg']);

        $this->actingAs($user)->post(route('product-units.store'), [
            'name' => 'Kilo',
            'abbreviation' => 'KG',
            'is_active' => '1',
        ])->assertSessionHasErrors('abbreviation');

        $packet = ProductUnit::query()->where('abbreviation', 'pkt')->firstOrFail();
        $this->actingAs($user)->delete(route('product-units.destroy', $packet))->assertRedirect();
        $this->assertSoftDeleted('product_units', ['id' => $packet->id]);

        $this->actingAs($user)->post(route('product-units.store'), [
            'name' => 'Packet',
            'abbreviation' => 'PKT',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('product_units', [
            'id' => $packet->id,
            'abbreviation' => 'pkt',
            'deleted_at' => null,
        ]);

        $this->actingAs($user)
            ->postJson(route('product-units.store'), [
                'name' => 'Carton',
                'abbreviation' => 'ctn',
                'is_active' => '1',
            ])
            ->assertCreated()
            ->assertJsonPath('unit.abbreviation', 'ctn');
    }

    public function test_product_image_can_be_uploaded(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = ProductCategory::factory()->create();
        $unit = ProductUnit::factory()->create();

        $this->actingAs($user)->post(route('products.store'), [
            'name' => 'Image Product',
            'sku' => 'PRD-IMG-01',
            'product_category_id' => $category->id,
            'product_unit_id' => $unit->id,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('product.jpg'),
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'PRD-IMG-01')->first();

        $this->assertNotNull($product?->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }
}
