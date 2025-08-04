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
        Schema::create('fs82_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lockout_id')->constrained();
            $table->foreignId('authorized_by')->constrained('users');
            $table->text('reason');
            $table->datetime('broken_at');
            $table->text('verification_notes');
            $table->boolean('worker_contacted')->default(false);
            $table->text('contact_attempts')->nullable();
            $table->string('lock_serial_number')->nullable();
            $table->json('witnesses')->nullable(); // IDs de testigos
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fs82_records');
    }
};
