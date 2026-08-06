<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subtask_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            
            // Tiempo
            $table->timestamp('started_at');
            $table->timestamp('stopped_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable(); // Calculado automáticamente
            
            $table->timestamps();
            
            // Índices
            $table->index('subtask_id');
            $table->index('user_id');
            $table->index('started_at');
            $table->index('stopped_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_logs');
    }
};