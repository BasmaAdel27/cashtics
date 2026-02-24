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
        Schema::create('withdraw_requests', function (Blueprint $table) {
            $table->id();
            $table->morphs('source');
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->float('amount');
            $table->string('status')->default('pending');
            $table->enum('type', ['withdraw', 'deposit','earning','request'])->default('withdraw');
            $table->string('pay_method')->nullable();
            $table->string('spaceremit_email')->nullable();
            $table->string('network_address')->nullable();
            $table->string('currency_type')->nullable();
            $table->string('wallet_address')->nullable();
            $table->string('paypal_email')->nullable();
            $table->string('name')->nullable();
            $table->string('id_number')->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdraw_requests');
    }
};
