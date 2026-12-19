<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->string('address')->nullable()->after('phone');
        });

        Schema::table('worker_attendances', function (Blueprint $table) {
            $table->string('work_type', 64)->nullable()->after('status');
            $table->string('responsibility')->nullable()->after('work_type');
            $table->decimal('working_hours', 8, 2)->nullable()->after('check_out');
            $table->string('shift_code', 32)->default('main')->after('attendance_date');
        });

        // Allow same worker at different locations on the same day; prevent duplicates per location/shift.
        // MySQL needs an index starting with worker_id for its foreign key, so add the new one before dropping the old.
        Schema::table('worker_attendances', function (Blueprint $table) {
            $table->unique(
                ['worker_id', 'location_id', 'attendance_date', 'shift_code'],
                'worker_attendance_shift_unique'
            );
        });

        Schema::table('worker_attendances', function (Blueprint $table) {
            $table->dropUnique(['worker_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::table('worker_attendances', function (Blueprint $table) {
            $table->unique(['worker_id', 'attendance_date']);
        });

        Schema::table('worker_attendances', function (Blueprint $table) {
            $table->dropUnique('worker_attendance_shift_unique');
            $table->dropColumn(['work_type', 'responsibility', 'working_hours', 'shift_code']);
        });

        Schema::table('workers', function (Blueprint $table) {
            $table->dropColumn('address');
        });
    }
};
