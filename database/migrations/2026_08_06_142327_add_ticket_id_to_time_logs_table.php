<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A time log now belongs to either a ticket or one of its subtasks.
     */
    public function up(): void
    {
        Schema::table('time_logs', function (Blueprint $table) {
            $table->foreignId('ticket_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        Schema::table('time_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('subtask_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('time_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ticket_id');
        });

        Schema::table('time_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('subtask_id')->nullable(false)->change();
        });
    }
};
