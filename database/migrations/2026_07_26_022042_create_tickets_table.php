<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('jira_link');
            $table->enum('status', ['pending', 'in_progress', 'review', 'done'])->default('pending');
            
            // Asignación
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            
            // Socialización
            $table->text('socialization_result')->nullable();
            $table->text('socialization_decisions')->nullable();
            $table->text('socialization_observations')->nullable();
            
            $table->timestamps();
            
            // Índices
            $table->index('status');
            $table->index('assigned_to');
            $table->index('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};