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
        // Check if table already exists before creating it
        if (!Schema::hasTable('instance_leaders')) {
            Schema::create('instance_leaders', function (Blueprint $table) {
                $table->id();
                $table->string('instance_id')->unique();
                $table->string('leader_type')->default('migration'); // migration, queue, etc.
                $table->timestamp('elected_at')->nullable();
                $table->timestamp('heartbeat_at')->nullable();
                $table->timestamp('expires_at')->nullable();

                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['leader_type', 'expires_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instance_leaders');
    }
};
