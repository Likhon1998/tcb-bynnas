<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_category_id' => ProductCategory::factory(),
            'product_unit_id' => ProductUnit::factory(),
            'product_brand_id' => null,
            'pack_name' => 'Carton',
            'piece_name' => 'Bottle',
            'pieces_per_carton' => 1,
            'base_qty_per_piece' => 1,
            'name' => fake()->unique()->words(3, true),
            'sku' => 'PRD-'.Str::upper(Str::random(6)),
            'barcode' => null,
            'description' => fake()->sentence(),
            'image_path' => null,
            'default_cost' => fake()->randomFloat(2, 10, 500),
            'default_selling_price' => 0,
            'default_pack_selling_price' => null,
            'reorder_level' => 10,
            'tracks_expiry' => false,
            'is_active' => true,
        ];
    }

    public function withExpiry(): static
    {
        return $this->state(fn () => ['tracks_expiry' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
