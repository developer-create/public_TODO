<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('project_task_checklist_items')) {
            return;
        }

        Schema::create('project_task_checklist_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('project_task_id')->index();
            $table->unsignedInteger('business_id')->index();
            $table->text('title');
            $table->boolean('is_completed')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('project_task_checklist_items');
    }
};
