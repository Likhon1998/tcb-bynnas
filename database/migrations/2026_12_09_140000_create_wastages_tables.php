<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wastages', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->date('wastage_date');
            $table->string('reason', 40);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'wastage_date']);
        });

        Schema::create('wastage_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wastage_id')->constrained('wastages')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_before', 15, 3);
            $table->decimal('quantity', 15, 3);
            $table->decimal('quantity_after', 15, 3);
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['wastage_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wastage_items');
        Schema::dropIfExists('wastages');
    }
};
