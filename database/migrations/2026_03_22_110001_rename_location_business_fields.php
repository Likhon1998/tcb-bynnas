<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->renameColumn('manager_name', 'contact_person');
            $table->renameColumn('phone', 'contact_number');
            $table->renameColumn('notes', 'description');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->renameColumn('contact_person', 'manager_name');
            $table->renameColumn('contact_number', 'phone');
            $table->renameColumn('description', 'notes');
        });
    }
};
