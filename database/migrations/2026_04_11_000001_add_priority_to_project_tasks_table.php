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
        if (! Schema::hasTable('project_tasks') || Schema::hasColumn('project_tasks', 'priority')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->string('priority', 20)->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('project_tasks') || ! Schema::hasColumn('project_tasks', 'priority')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropColumn('priority');
        });
    }
};
