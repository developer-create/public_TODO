<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsPaidToEssentialsLeaveTypes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('essentials_leave_types', function (Blueprint $table) {
            if (!Schema::hasColumn('essentials_leave_types', 'is_paid')) {
                $table->boolean('is_paid')->default(true);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('essentials_leave_types', function (Blueprint $table) {
            if (Schema::hasColumn('essentials_leave_types', 'is_paid')) {
                $table->dropColumn('is_paid');
            }
        });
    }
}
