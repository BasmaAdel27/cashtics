<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE withdraw_requests MODIFY COLUMN type ENUM('withdraw', 'deposit', 'earning', 'request', 'refund') DEFAULT 'withdraw'");
    }

    public function down(): void
    {
        // revert back if needed
        DB::statement("ALTER TABLE withdraw_requests MODIFY COLUMN type ENUM('withdraw', 'deposit', 'earning', 'request') DEFAULT 'withdraw'");
    }
};
