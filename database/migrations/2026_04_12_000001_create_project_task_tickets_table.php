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
        if (Schema::hasTable('project_task_tickets')) {
            return;
        }

        Schema::create('project_task_tickets', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('project_task_id');
            $table->string('title');
            $table->text('brief_description')->nullable();
            $table->dateTime('issue_at');
            $table->string('status', 32)->default('open');
            $table->unsignedInteger('created_by');
            $table->timestamps();

            $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('project_task_tickets');
    }
};
