<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Restrict legacy statuses to open / closed.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('project_task_tickets')) {
            return;
        }

        DB::table('project_task_tickets')->whereIn('status', ['in_progress', 'resolved'])->update(['status' => 'open']);
        DB::table('project_task_tickets')->whereNotIn('status', ['open', 'closed'])->update(['status' => 'open']);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
};
