<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDueDateToProjectTasksTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('project_tasks')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                if (! Schema::hasColumn('project_tasks', 'due_date')) {
                    $table->date('due_date')->nullable()->after('end_date');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('project_tasks')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                if (Schema::hasColumn('project_tasks', 'due_date')) {
                    $table->dropColumn('due_date');
                }
            });
        }
    }
}
