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
            if (! Schema::hasColumn('project_tasks', 'todo_id')) {
                $table->unsignedInteger('todo_id')->nullable()->after('project_checklist_id');
                $table->foreign('todo_id')->references('id')->on('essentials_to_dos')->onDelete('cascade');
                $table->unique('todo_id'); // Ensure one-to-one relationship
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
        if (! Schema::hasTable('project_tasks') || ! Schema::hasColumn('project_tasks', 'todo_id')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            try {
                $table->dropForeign(['todo_id']);
            } catch (\Throwable $e) {
                // Ignore missing foreign key.
            }
            try {
                $table->dropUnique(['todo_id']);
            } catch (\Throwable $e) {
                // Ignore missing unique index.
            }
            $table->dropColumn('todo_id');
        });
    }
};
