<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fs81_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lockout_id')->constrained()->onDelete('cascade');
            $table->foreignId('released_by')->constrained('users')->onDelete('cascade');
            $table->text('release_reason');
            $table->json('verification_checklist')->nullable();
            $table->json('final_inspection')->nullable();
            $table->enum('equipment_condition', ['normal', 'requires_attention', 'maintenance_needed'])->default('normal');
            $table->json('geolocation')->nullable();
            $table->json('release_images')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'in_progress', 'completed'])->default('draft');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fs81_records');
    }
};
