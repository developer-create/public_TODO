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
        if (Schema::hasTable('project_tasks') && ! Schema::hasColumn('project_tasks', 'file_path')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->string('file_path')->nullable()->after('remark');
            });
        }

        if (!Schema::hasTable('project_task_user')) {
            Schema::create('project_task_user', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('project_task_id');
                $table->unsignedInteger('user_id');
                $table->timestamps();

                $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('project_task_user');
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'file_path')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn('file_path');
            });
        }
    }
};
