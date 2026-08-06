<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subtasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            
            $table->enum('status', ['pending', 'in_progress', 'done'])->default('pending');

            $table->unsignedSmallInteger('scrum_score')->nullable();
            $table->unsignedInteger('estimated_time_minutes')->nullable();

            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('started_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('assigned_to');
            $table->index('ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subtasks');
    }
};