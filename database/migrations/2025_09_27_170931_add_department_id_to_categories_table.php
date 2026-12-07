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
        if (! Schema::hasTable('categories') || Schema::hasColumn('categories', 'department_id')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->integer('department_id')->nullable()->after('parent_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('categories') || ! Schema::hasColumn('categories', 'department_id')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('department_id');
        });
    }
};
