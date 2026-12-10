<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('default_selling_price', 15, 2)->default(0)->after('default_cost');
        });

        $rows = DB::table('location_product_prices')
            ->select('product_id', DB::raw('MAX(selling_price) as selling_price'))
            ->where('selling_price', '>', 0)
            ->groupBy('product_id')
            ->get();

        foreach ($rows as $row) {
            DB::table('products')
                ->where('id', $row->product_id)
                ->where('default_selling_price', 0)
                ->update(['default_selling_price' => $row->selling_price]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('default_selling_price');
        });
    }
};
