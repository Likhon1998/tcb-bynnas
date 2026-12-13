<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('tracks_expiry')->default(false)->after('reorder_level');
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->date('expires_on')->nullable()->after('notes');
        });

        Schema::create('inventory_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->date('expires_on');
            $table->decimal('quantity', 15, 3);
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['location_id', 'expires_on']);
            $table->index(['product_id', 'expires_on']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_lots');

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropColumn('expires_on');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('tracks_expiry');
        });
    }
};
