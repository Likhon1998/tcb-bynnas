<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->date('attendance_date');
            $table->string('status', 32)->default('present')->index();
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->decimal('wage_amount', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['worker_id', 'attendance_date']);
            $table->index(['location_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_attendances');
    }
};
