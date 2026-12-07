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
        if (! Schema::hasTable('project_task_tags')) {
            Schema::create('project_task_tags', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('business_id')->unsigned();
                $table->string('name');
                $table->string('color')->nullable();
                $table->timestamps();

                $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('project_task_tag_pivot')) {
            Schema::create('project_task_tag_pivot', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('project_task_id')->unsigned();
                $table->integer('project_task_tag_id')->unsigned();

                $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
                $table->foreign('project_task_tag_id')->references('id')->on('project_task_tags')->onDelete('cascade');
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
        Schema::dropIfExists('project_task_tag_pivot');
        Schema::dropIfExists('project_task_tags');
    }
};
