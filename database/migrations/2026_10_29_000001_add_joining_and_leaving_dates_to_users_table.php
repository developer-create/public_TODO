<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'joining_date')) {
                $table->date('joining_date')->nullable()->after('dob');
            }
            if (! Schema::hasColumn('users', 'leaving_date')) {
                $table->date('leaving_date')->nullable()->after('joining_date');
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
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'leaving_date')) {
                $table->dropColumn('leaving_date');
            }
            if (Schema::hasColumn('users', 'joining_date')) {
                $table->dropColumn('joining_date');
            }
        });
    }
};
