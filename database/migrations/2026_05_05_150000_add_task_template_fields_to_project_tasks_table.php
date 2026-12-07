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
        if (! Schema::hasTable('project_tasks')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('project_tasks', 'task_template')) {
                $table->string('task_template')->nullable()->after('priority');
            }
            if (! Schema::hasColumn('project_tasks', 'task_template_fields')) {
                $table->text('task_template_fields')->nullable()->after('task_template');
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
        if (! Schema::hasTable('project_tasks')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('project_tasks', 'task_template_fields')) {
                $table->dropColumn('task_template_fields');
            }
            if (Schema::hasColumn('project_tasks', 'task_template')) {
                $table->dropColumn('task_template');
            }
        });
    }
};

