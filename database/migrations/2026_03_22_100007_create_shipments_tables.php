<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 64)->unique();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->date('shipment_date');
            $table->string('status', 32)->default('draft')->index();
            $table->string('supplier_name')->nullable();
            $table->decimal('total_quantity', 15, 3)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->timestamp('received_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'shipment_date']);
            $table->index(['location_id', 'status']);
        });

        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['shipment_id', 'product_id']);
        });

        Schema::create('shipment_workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->constrained()->restrictOnDelete();
            $table->string('role', 100)->nullable();
            $table->decimal('wage_amount', 15, 2)->nullable();
            $table->timestamps();

            $table->unique(['shipment_id', 'worker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_workers');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
