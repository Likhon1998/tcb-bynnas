<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('transaction_type', 32)->default('sale')->after('status')->index();
            $table->string('responsible_employee')->nullable()->after('customer_phone');
            $table->foreignId('confirmed_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->timestamp('inventory_posted_at')->nullable()->after('confirmed_by');
            $table->timestamp('cancelled_at')->nullable()->after('inventory_posted_at');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->string('unit_name', 50)->nullable()->after('product_id');
        });

        DB::table('sales')->where('status', 'completed')->whereNull('inventory_posted_at')->update([
            'inventory_posted_at' => DB::raw('updated_at'),
            'transaction_type' => 'sale',
        ]);
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('unit_name');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn([
                'transaction_type',
                'responsible_employee',
                'inventory_posted_at',
                'cancelled_at',
            ]);
        });
    }
};
