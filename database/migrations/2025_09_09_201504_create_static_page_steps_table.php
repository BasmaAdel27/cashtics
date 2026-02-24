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
        Schema::create('static_page_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('static_page_id')->constrained()->onDelete('cascade');
            $table->json('step_name')->nullable();
            $table->json('step_description')->nullable();
            $table->integer('step_order')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('static_page_steps');
    }
};
