<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->time('arrival_time')->nullable()->after('shipment_date');
            $table->string('responsible_person')->nullable()->after('vehicle_id');
            $table->unsignedInteger('workers_count')->default(0)->after('responsible_person');
            $table->string('driver_name')->nullable()->after('workers_count');
            $table->string('driver_phone', 50)->nullable()->after('driver_name');
            $table->string('vehicle_registration', 64)->nullable()->after('driver_phone');
            $table->string('vehicle_type', 64)->nullable()->after('vehicle_registration');
            $table->timestamp('inventory_posted_at')->nullable()->after('received_at');
            $table->foreignId('confirmed_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->decimal('expected_quantity', 15, 3)->nullable()->after('product_id');
            $table->decimal('received_quantity', 15, 3)->default(0)->after('expected_quantity');
            $table->string('unit_name', 50)->nullable()->after('received_quantity');
            $table->text('notes')->nullable()->after('line_total');
        });

        // Copy legacy quantity into received_quantity for existing rows.
        DB::table('shipment_items')->update([
            'received_quantity' => DB::raw('quantity'),
            'expected_quantity' => DB::raw('quantity'),
        ]);

        Schema::table('shipment_workers', function (Blueprint $table) {
            $table->string('worker_name')->nullable()->after('worker_id');
            $table->string('location_name')->nullable()->after('role');
        });

        // Normalize legacy statuses to the new workflow values.
        DB::table('shipments')->whereIn('status', ['draft', 'in_transit'])->update(['status' => 'pending']);

        DB::table('shipments')
            ->where('status', 'received')
            ->whereNull('inventory_posted_at')
            ->whereNotNull('received_at')
            ->update([
                'inventory_posted_at' => DB::raw('received_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('shipment_workers', function (Blueprint $table) {
            $table->dropColumn(['worker_name', 'location_name']);
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropColumn(['expected_quantity', 'received_quantity', 'unit_name', 'notes']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn([
                'arrival_time',
                'responsible_person',
                'workers_count',
                'driver_name',
                'driver_phone',
                'vehicle_registration',
                'vehicle_type',
                'inventory_posted_at',
            ]);
        });
    }
};
