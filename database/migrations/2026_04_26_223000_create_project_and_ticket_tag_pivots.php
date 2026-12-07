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
        if (! Schema::hasTable('project_checklist_tag_pivot')) {
            Schema::create('project_checklist_tag_pivot', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('project_checklist_id')->unsigned();
                $table->integer('project_task_tag_id')->unsigned();

                $table->foreign('project_checklist_id')->references('id')->on('project_checklists')->onDelete('cascade');
                $table->foreign('project_task_tag_id')->references('id')->on('project_task_tags')->onDelete('cascade');
                $table->unique(['project_checklist_id', 'project_task_tag_id'], 'proj_checklist_tag_unique');
            });
        }

        if (! Schema::hasTable('project_task_ticket_tag_pivot')) {
            Schema::create('project_task_ticket_tag_pivot', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('project_task_ticket_id')->unsigned();
                $table->integer('project_task_tag_id')->unsigned();

                $table->foreign('project_task_ticket_id')->references('id')->on('project_task_tickets')->onDelete('cascade');
                $table->foreign('project_task_tag_id')->references('id')->on('project_task_tags')->onDelete('cascade');
                $table->unique(['project_task_ticket_id', 'project_task_tag_id'], 'proj_ticket_tag_unique');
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
        Schema::dropIfExists('project_task_ticket_tag_pivot');
        Schema::dropIfExists('project_checklist_tag_pivot');
    }
};
