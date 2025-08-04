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
        Schema::create('fs03_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lockout_id')->constrained()->onDelete('cascade');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->text('work_description');
            $table->json('safety_measures')->nullable();
            $table->json('energy_sources')->nullable();
            $table->json('isolation_points')->nullable();
            $table->json('verification_steps')->nullable();
            $table->json('geolocation')->nullable();
            $table->json('inspection_images')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'in_progress', 'completed'])->default('draft');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fs03_records');
    }
};
