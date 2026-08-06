<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Closing notes written per subtask when the ticket is socialized.
     */
    public function up(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            $table->text('socialization_notes')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            $table->dropColumn('socialization_notes');
        });
    }
};
