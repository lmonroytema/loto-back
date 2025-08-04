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
        Schema::create('lockouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->enum('status', ['activo', 'extendido', 'liberado', 'vencido'])->default('activo');
            $table->string('work_type');
            $table->text('work_description')->nullable();
            $table->integer('estimated_duration'); // en minutos
            $table->datetime('start_time');
            $table->datetime('estimated_end_time');
            $table->datetime('actual_end_time')->nullable();
            $table->text('notes')->nullable();
            $table->string('lockout_code')->unique(); // Código único para QR
            $table->json('energy_sources_blocked'); // Fuentes de energía bloqueadas
            $table->boolean('is_emergency')->default(false);
            $table->text('release_notes')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lockouts');
    }
};
