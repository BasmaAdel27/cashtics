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
        Schema::create('service_names', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_id')->nullable()->constrained('socials')->cascadeOnDelete();
            $table->json('name');
            $table->enum('type',['video','other']);
            $table->boolean('status')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_names');
    }
};
