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
        if (Schema::hasTable('essentials_performance_weekly')) {
            return;
        }

        Schema::create('essentials_performance_weekly', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('user_id');
            $table->date('week_start');
            $table->date('week_end');

            $table->unsignedInteger('assigned_tasks')->default(0);
            $table->unsignedInteger('completed_tasks')->default(0);
            $table->unsignedInteger('on_time_completed_tasks')->default(0);
            $table->unsignedInteger('overdue_tasks')->default(0);

            $table->unsignedInteger('attendance_days')->default(0);
            $table->unsignedInteger('working_days')->default(0);

            $table->decimal('attendance_score', 5, 2)->default(0);
            $table->decimal('task_completion_score', 5, 2)->default(0);
            $table->decimal('behavior_score', 5, 2)->default(0);
            $table->decimal('office_discipline_score', 5, 2)->default(0);
            $table->decimal('overall_score', 5, 2)->default(0);
            $table->string('grade', 10)->nullable();

            $table->json('meta')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['business_id', 'user_id', 'week_start', 'week_end'], 'essentials_perf_weekly_unique');
            $table->index(['business_id', 'week_start', 'week_end'], 'essentials_perf_weekly_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('essentials_performance_weekly');
    }
};

