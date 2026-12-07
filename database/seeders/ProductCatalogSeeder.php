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
        ];

        foreach ($units as $unit) {
            ProductUnit::query()->updateOrCreate(
                ['abbreviation' => $unit['abbreviation']],
                $unit + ['is_active' => true]
            );
        }

        $categories = [
            ['slug' => 'regular', 'name' => 'নিয়মিত পণ্য', 'description' => 'টিসিবি নিয়মিত পণ্য'],
            ['slug' => 'optional', 'name' => 'ঐচ্ছিক পণ্য', 'description' => 'টিসিবি ঐচ্ছিক পণ্য'],
            ['slug' => 'seasonal', 'name' => 'মৌসুমি পণ্য', 'description' => 'টিসিবি মৌসুমি পণ্য'],
            ['slug' => 'oil-fat', 'name' => 'তেল ও চর্বি', 'description' => 'রান্নার তেল'],
            ['slug' => 'rice-grains', 'name' => 'চাল ও শস্য', 'description' => 'চাল ও শস্যজাত'],
            ['slug' => 'pulses', 'name' => 'ডাল', 'description' => 'ডালজাত পণ্য'],
            ['slug' => 'sugar-salt', 'name' => 'চিনি ও লবণ', 'description' => 'চিনি, লবণ ও মসলা'],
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

        foreach (['Rupchanda', 'Teer', 'Fresh', 'Radhuni', 'Pran'] as $brandName) {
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
        $pc = ProductUnit::query()->where('abbreviation', 'pc')->firstOrFail();

        $products = [
            // Regular
            [
                'category' => 'regular',
                'unit_id' => $liter->id,
                'pack_name' => 'Carton',
                'piece_name' => 'Bottle',
                'pieces_per_carton' => 12,
                'base_qty_per_piece' => 1,
                'name' => 'সয়াবিন তেল',
                'sku' => 'TCB-OIL-SOY',
                'reorder_level' => 50,
            ],
            [
                'category' => 'regular',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'মসুর ডাল',
                'sku' => 'TCB-DAL-MASOOR',
                'reorder_level' => 80,
            ],
            [
                'category' => 'regular',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'চিনি',
                'sku' => 'TCB-SUGAR',
                'reorder_level' => 80,
            ],
            [
                'category' => 'regular',
                'unit_id' => $kg->id,
                'pack_name' => 'Bosta',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 50,
                'name' => 'চাল',
                'sku' => 'TCB-RICE',
                'reorder_level' => 100,
            ],
            // Optional
            [
                'category' => 'optional',
                'unit_id' => $pc->id,
                'pack_name' => 'Piece',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'গোসলের সাবান',
                'sku' => 'TCB-SOAP-BATH',
                'reorder_level' => 100,
            ],
            [
                'category' => 'optional',
                'unit_id' => $pc->id,
                'pack_name' => 'Piece',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'কাপড় কাচার সাবান',
                'sku' => 'TCB-SOAP-LAUNDRY',
                'reorder_level' => 100,
            ],
            [
                'category' => 'optional',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'ডিটারজেন্ট পাউডার',
                'sku' => 'TCB-DETERGENT',
                'reorder_level' => 60,
            ],
            [
                'category' => 'optional',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'লবণ',
                'sku' => 'TCB-SALT',
                'reorder_level' => 60,
            ],
            [
                'category' => 'optional',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 0.5,
                'name' => 'চা',
                'sku' => 'TCB-TEA',
                'reorder_level' => 40,
            ],
            [
                'category' => 'optional',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 2,
                'name' => 'আটা',
                'sku' => 'TCB-FLOUR',
                'reorder_level' => 60,
            ],
            [
                'category' => 'optional',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 0.2,
                'name' => 'মসলা',
                'sku' => 'TCB-SPICE',
                'reorder_level' => 40,
            ],
            // Seasonal
            [
                'category' => 'seasonal',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'ছোলা',
                'sku' => 'TCB-CHICKPEA',
                'reorder_level' => 40,
            ],
            [
                'category' => 'seasonal',
                'unit_id' => $kg->id,
                'pack_name' => 'Packet',
                'piece_name' => null,
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 1,
                'name' => 'খেজুর',
                'sku' => 'TCB-DATES',
                'reorder_level' => 30,
            ],
        ];

        foreach ($products as $product) {
            $category = ProductCategory::query()->where('slug', $product['category'])->firstOrFail();

            Product::query()->updateOrCreate(
                ['sku' => $product['sku']],
                [
                    'product_category_id' => $category->id,
                    'product_unit_id' => $product['unit_id'],
                    'product_brand_id' => null,
                    'pack_name' => $product['pack_name'],
                    'piece_name' => $product['piece_name'],
                    'pieces_per_carton' => $product['pieces_per_carton'],
                    'base_qty_per_piece' => $product['base_qty_per_piece'],
                    'name' => $product['name'],
                    'sku' => $product['sku'],
                    'description' => 'টিসিবি '.$product['name'],
                    'default_cost' => 0,
                    'is_active' => true,
                ]
            );
        }
    }
}
