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
        Schema::create('lockout_workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lockout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->datetime('joined_at');
            $table->datetime('left_at')->nullable();
            $table->text('join_notes')->nullable();
            $table->text('leave_notes')->nullable();
            $table->timestamps();
            
            $table->unique(['lockout_id', 'user_id', 'joined_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lockout_workers');
    }
};
