<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use Illuminate\Database\Seeder;

class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'কিলোগ্রাম', 'abbreviation' => 'kg'],
            ['name' => 'লিটার', 'abbreviation' => 'L'],
            ['name' => 'পিস', 'abbreviation' => 'pc'],
            ['name' => 'বস্তা', 'abbreviation' => 'bag'],
            ['name' => 'কার্টন', 'abbreviation' => 'ctn'],
        ];

        foreach ($units as $unit) {
            ProductUnit::query()->updateOrCreate(
                ['abbreviation' => $unit['abbreviation']],
                $unit + ['is_active' => true]
            );
        }

        $categories = [
            ['slug' => 'rice-grains', 'name' => 'চাল ও শস্য', 'description' => 'প্রধান চাল ও শস্যজাত পণ্য'],
            ['slug' => 'oil-fat', 'name' => 'তেল ও চর্বি', 'description' => 'রান্নার তেল ও সংশ্লিষ্ট পণ্য'],
            ['slug' => 'sugar-salt', 'name' => 'চিনি ও লবণ', 'description' => 'চিনি, লবণ ও মসলা'],
            ['slug' => 'pulses', 'name' => 'ডাল', 'description' => 'ডাল ও ডালজাত পণ্য'],
            ['slug' => 'packaged-goods', 'name' => 'প্যাকেটজাত পণ্য', 'description' => 'প্যাকেটজাত ভোগ্যপণ্য'],
        ];

        foreach ($categories as $index => $category) {
            ProductCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'slug' => $category['slug'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }

        $brands = [
            'Rupchanda',
            'Teer',
            'Fresh',
            'Radhuni',
            'Pran',
        ];

        foreach ($brands as $brandName) {
            ProductBrand::query()->updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($brandName)],
                [
                    'name' => $brandName,
                    'is_active' => true,
                ]
            );
        }

        $kg = ProductUnit::query()->where('abbreviation', 'kg')->firstOrFail();
        $liter = ProductUnit::query()->whereRaw('LOWER(abbreviation) = ?', ['l'])->firstOrFail();
        $bag = ProductUnit::query()->where('abbreviation', 'bag')->firstOrFail();
        $ctn = ProductUnit::query()->where('abbreviation', 'ctn')->firstOrFail();
        $rupchanda = ProductBrand::query()->where('slug', 'rupchanda')->first();
        $teer = ProductBrand::query()->where('slug', 'teer')->first();
        $fresh = ProductBrand::query()->where('slug', 'fresh')->first();

        $products = [
            [
                'category' => 'rice-grains',
                'unit_id' => $kg->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Miniket Rice',
                'sku' => 'PRD-RICE-001',
                'default_cost' => 68.00,
                'reorder_level' => 100,
            ],
            [
                'category' => 'rice-grains',
                'unit_id' => $bag->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Nazirshail Rice 50kg',
                'sku' => 'PRD-RICE-002',
                'default_cost' => 3200.00,
                'reorder_level' => 20,
            ],
            [
                'category' => 'oil-fat',
                'unit_id' => $kg->id,
                'brand_id' => $rupchanda?->id,
                'pieces_per_carton' => 6,
                'base_qty_per_piece' => 1,
                'name' => 'Rupchanda Oil 1kg × 6',
                'sku' => 'PRD-OIL-RUP-1KG6',
                'default_cost' => 145.00,
                'reorder_level' => 80,
            ],
            [
                'category' => 'oil-fat',
                'unit_id' => $liter->id,
                'brand_id' => $teer?->id,
                'pieces_per_carton' => 4,
                'base_qty_per_piece' => 5,
                'name' => 'Teer Oil 5L × 4',
                'sku' => 'PRD-OIL-TEER-5L4',
                'default_cost' => 720.00,
                'reorder_level' => 40,
            ],
            [
                'category' => 'oil-fat',
                'unit_id' => $liter->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Soybean Oil',
                'sku' => 'PRD-OIL-001',
                'default_cost' => 145.00,
                'reorder_level' => 80,
            ],
            [
                'category' => 'sugar-salt',
                'unit_id' => $kg->id,
                'brand_id' => $fresh?->id,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Refined Sugar',
                'sku' => 'PRD-SUG-001',
                'default_cost' => 95.00,
                'reorder_level' => 60,
            ],
            [
                'category' => 'sugar-salt',
                'unit_id' => $kg->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Iodized Salt',
                'sku' => 'PRD-SLT-001',
                'default_cost' => 28.00,
                'reorder_level' => 40,
            ],
            [
                'category' => 'pulses',
                'unit_id' => $kg->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Masoor Dal',
                'sku' => 'PRD-DAL-001',
                'default_cost' => 110.00,
                'reorder_level' => 50,
            ],
            [
                'category' => 'pulses',
                'unit_id' => $kg->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Mug Dal',
                'sku' => 'PRD-DAL-002',
                'default_cost' => 135.00,
                'reorder_level' => 40,
            ],
            [
                'category' => 'packaged-goods',
                'unit_id' => $ctn->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Instant Noodles Carton',
                'sku' => 'PRD-PKG-001',
                'default_cost' => 780.00,
                'reorder_level' => 15,
            ],
            [
                'category' => 'oil-fat',
                'unit_id' => $liter->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Palm Oil',
                'sku' => 'PRD-OIL-002',
                'default_cost' => 132.00,
                'reorder_level' => 70,
            ],
            [
                'category' => 'rice-grains',
                'unit_id' => $kg->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Atap Rice',
                'sku' => 'PRD-RICE-003',
                'default_cost' => 52.00,
                'reorder_level' => 120,
            ],
            [
                'category' => 'packaged-goods',
                'unit_id' => $ctn->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Biscuit Assorted Carton',
                'sku' => 'PRD-PKG-002',
                'default_cost' => 920.00,
                'reorder_level' => 12,
            ],
            [
                'category' => 'sugar-salt',
                'unit_id' => $kg->id,
                'brand_id' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'Gur (Jaggery)',
                'sku' => 'PRD-SUG-002',
                'default_cost' => 85.00,
                'reorder_level' => 35,
            ],
        ];

        foreach ($products as $product) {
            $category = ProductCategory::query()->where('slug', $product['category'])->firstOrFail();

            Product::query()->updateOrCreate(
                ['sku' => $product['sku']],
                [
                    'product_category_id' => $category->id,
                    'product_unit_id' => $product['unit_id'],
                    'product_brand_id' => $product['brand_id'],
                    'pieces_per_carton' => $product['pieces_per_carton'],
                    'base_qty_per_piece' => $product['base_qty_per_piece'],
                    'name' => $product['name'],
                    'sku' => $product['sku'],
                    'description' => $product['name'].' catalog item',
                    'default_cost' => $product['default_cost'],
                    'reorder_level' => $product['reorder_level'],
                    'is_active' => true,
                ]
            );
        }
    }
}
