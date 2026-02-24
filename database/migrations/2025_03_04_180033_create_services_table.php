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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('celebrity_id')->constrained('users')->cascadeOnDelete(); //celebrity type=celebrity
            $table->foreignId('social_id')->constrained('socials')->cascadeOnDelete();
            $table->foreignId('service_name_id')->constrained('service_names')->cascadeOnDelete();
            $table->string('provider_account');
            $table->longText('service_details');
            $table->float('price');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
