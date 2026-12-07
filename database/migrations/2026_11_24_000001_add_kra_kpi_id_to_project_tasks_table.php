<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddKraKpiIdToProjectTasksTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('project_tasks') && ! Schema::hasColumn('project_tasks', 'kra_kpi_id')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->unsignedInteger('kra_kpi_id')->nullable()->index()->after('task_template');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'kra_kpi_id')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn('kra_kpi_id');
            });
        }
    }
}
