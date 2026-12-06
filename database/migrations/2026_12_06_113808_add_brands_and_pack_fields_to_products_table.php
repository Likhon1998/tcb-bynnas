<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_brand_id')
                ->nullable()
                ->after('product_unit_id')
                ->constrained('product_brands')
                ->nullOnDelete();
            $table->unsignedInteger('pieces_per_carton')
                ->default(1)
                ->after('product_brand_id');
            $table->decimal('base_qty_per_piece', 15, 3)
                ->default(1)
                ->after('pieces_per_carton');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_brand_id');
            $table->dropColumn(['pieces_per_carton', 'base_qty_per_piece']);
        });

        Schema::dropIfExists('product_brands');
    }
};
