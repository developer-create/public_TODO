<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        if (! Schema::hasColumn('project_tasks', 'task_status_text')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->string('task_status_text', 32)->nullable()->after('review_status')->index();
            });
        }

        // Backfill for existing rows
        DB::table('project_tasks')
            ->whereNull('task_status_text')
            ->where('status', 1)
            ->update(['task_status_text' => 'complete']);

        DB::table('project_tasks')
            ->whereNull('task_status_text')
            ->where('status', 0)
            ->where('review_status', 'in_review')
            ->update(['task_status_text' => 'in_review']);

        DB::table('project_tasks')
            ->whereNull('task_status_text')
            ->where('status', 0)
            ->update(['task_status_text' => 'incomplete']);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('project_tasks') || ! Schema::hasColumn('project_tasks', 'task_status_text')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropColumn('task_status_text');
        });
    }
};

