<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 64)->unique();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->date('adjustment_date');
            $table->string('type', 32)->default('mixed')->index();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'adjustment_date']);
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_before', 15, 3)->default(0);
            $table->decimal('quantity_change', 15, 3);
            $table->decimal('quantity_after', 15, 3)->default(0);
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->unique(['stock_adjustment_id', 'product_id'], 'stock_adj_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
    }
};
