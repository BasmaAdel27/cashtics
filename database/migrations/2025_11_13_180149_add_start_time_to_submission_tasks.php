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
        Schema::table('submission_tasks', function (Blueprint $table) {
            $table->time('startTime')->nullable();
            $table->time('endTime')->nullable();
            $table->boolean('press_link')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submission_tasks', function (Blueprint $table) {
            //
        });
    }
};
