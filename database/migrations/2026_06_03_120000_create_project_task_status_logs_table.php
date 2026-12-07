<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_task_status_logs')) {
            return;
        }

        Schema::create('project_task_status_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('project_task_id');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->timestamp('changed_at')->useCurrent();
            $table->unsignedInteger('changed_by')->nullable();
            $table->timestamps();

            $table->index(['project_task_id', 'changed_at']);
            $table->foreign('project_task_id')
                ->references('id')
                ->on('project_tasks')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_status_logs');
    }
};
