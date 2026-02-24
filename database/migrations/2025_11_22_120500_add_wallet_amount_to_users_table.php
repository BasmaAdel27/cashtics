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
        Schema::table('users', function (Blueprint $table) {
            // Adding wallet_amount with a precise decimal type for currency storage.
            // Using decimal instead of float to avoid rounding issues.
            if (! Schema::hasColumn('users', 'wallet_amount')) {
                $table->decimal('wallet_amount', 12, 2)->default(0)->after('password');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'wallet_amount')) {
                $table->dropColumn('wallet_amount');
            }
        });
    }
};
