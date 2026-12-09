<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        try {
            Schema::table('shipment_workers', function (Blueprint $table) {
                $table->dropForeign(['worker_id']);
            });
        } catch (\Throwable) {
            // Fresh installs / partial deploys may already lack this FK name.
        }

        try {
            Schema::table('shipment_workers', function (Blueprint $table) {
                $table->dropUnique(['shipment_id', 'worker_id']);
            });
        } catch (\Throwable) {
            // Fresh installs already create shipment_workers without this unique index.
        }

        Schema::table('shipment_workers', function (Blueprint $table) {
            $table->unsignedBigInteger('worker_id')->nullable()->change();
        });

        try {
            Schema::table('shipment_workers', function (Blueprint $table) {
                $table->foreign('worker_id')->references('id')->on('workers')->nullOnDelete();
            });
        } catch (\Throwable) {
            // FK may already exist with the desired definition.
        }
    }

    public function down(): void
    {
        try {
            Schema::table('shipment_workers', function (Blueprint $table) {
                $table->dropForeign(['worker_id']);
            });
        } catch (\Throwable) {
            //
        }

        Schema::table('shipment_workers', function (Blueprint $table) {
            $table->unsignedBigInteger('worker_id')->nullable(false)->change();
        });

        Schema::table('shipment_workers', function (Blueprint $table) {
            $table->foreign('worker_id')->references('id')->on('workers')->restrictOnDelete();
            $table->unique(['shipment_id', 'worker_id']);
        });
    }
};
