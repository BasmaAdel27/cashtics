<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, handle any duplicate user_id entries by keeping only the first one
        // This is a safety measure before adding the unique constraint
        $duplicates = DB::table('wallets')
            ->select('user_id', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            // Delete all wallets for this user except the one we're keeping
            DB::table('wallets')
                ->where('user_id', $duplicate->user_id)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }

        Schema::table('wallets', function (Blueprint $table) {
            // Change amount column from float to decimal for precision
            $table->decimal('amount', 12, 2)->default(0)->change();

            // Add unique constraint on user_id to prevent duplicates
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            // Remove unique constraint
            $table->dropUnique(['user_id']);

            // Revert amount column back to float
            $table->float('amount')->change();
        });
    }
};

