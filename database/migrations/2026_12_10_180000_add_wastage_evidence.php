<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wastages', function (Blueprint $table) {
            $table->text('evidence_note')->nullable()->after('notes');
        });

        Schema::create('wastage_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wastage_id')->constrained('wastages')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wastage_evidences');

        Schema::table('wastages', function (Blueprint $table) {
            $table->dropColumn('evidence_note');
        });
    }
};
