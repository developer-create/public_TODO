<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddKraKpiSopFilesToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'kpi_file')) {
                $table->string('kpi_file')->nullable();
            }
            if (! Schema::hasColumn('users', 'kra_file')) {
                $table->string('kra_file')->nullable();
            }
            if (! Schema::hasColumn('users', 'sop_file')) {
                $table->string('sop_file')->nullable();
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
            if (Schema::hasColumn('users', 'kpi_file')) {
                $table->dropColumn('kpi_file');
            }
            if (Schema::hasColumn('users', 'kra_file')) {
                $table->dropColumn('kra_file');
            }
            if (Schema::hasColumn('users', 'sop_file')) {
                $table->dropColumn('sop_file');
            }
        });
    }
}

