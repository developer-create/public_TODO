<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaskCategoryToTodosAndProjectTasksTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('essentials_to_dos') && ! Schema::hasColumn('essentials_to_dos', 'task_category')) {
            Schema::table('essentials_to_dos', function (Blueprint $table) {
                $table->string('task_category', 100)->nullable()->after('priority');
            });
        }

        if (Schema::hasTable('project_tasks') && ! Schema::hasColumn('project_tasks', 'task_category')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->string('task_category', 100)->nullable()->after('priority');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('essentials_to_dos') && Schema::hasColumn('essentials_to_dos', 'task_category')) {
            Schema::table('essentials_to_dos', function (Blueprint $table) {
                $table->dropColumn('task_category');
            });
        }

        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'task_category')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn('task_category');
            });
        }
    }
}
