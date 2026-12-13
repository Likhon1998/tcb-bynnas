<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        $map = [
            'Fleet' => ['vehicle.', 'driver.'],
            'Products' => ['product.', 'product_unit.', 'product_brand.', 'product_category.', 'category.', 'brand.', 'unit.'],
            'Pricing' => ['pricing.', 'price.'],
            'Inventory' => ['wastage.', 'inventory.', 'stock.'],
        ];

        foreach ($map as $module => $prefixes) {
            foreach ($prefixes as $prefix) {
                DB::table('activity_logs')
                    ->where('action', 'like', $prefix.'%')
                    ->where(function ($query) {
                        $query->whereNull('module')->orWhere('module', 'System');
                    })
                    ->update(['module' => $module]);
            }
        }
    }

    public function down(): void
    {
        // Module classification is not reversed automatically.
    }
};
