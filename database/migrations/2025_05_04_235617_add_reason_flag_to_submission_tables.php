<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('submission_tasks', function (Blueprint $table) {
            $table->text('reason_flag')->nullable()->after('flag');
        });

        Schema::table('submission_special_orders', function (Blueprint $table) {
            $table->text('reason_flag')->nullable()->after('flag');
        });
    }

    public function down()
    {
        Schema::table('submission_tasks', function (Blueprint $table) {
            $table->dropColumn('reason_flag');
        });

        Schema::table('submission_special_orders', function (Blueprint $table) {
            $table->dropColumn('reason_flag');
        });
    }

};
