<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('management_daily_reports');

        Schema::create('management_daily_reports', function (Blueprint $table) {
            $table->increments('id');
            $table->date('report_date');
            $table->unsignedInteger('prepared_by_user_id')->nullable();
            $table->string('department')->nullable();
            $table->json('tasks_completed')->nullable();
            $table->json('ongoing_tasks')->nullable();
            $table->json('pending_tasks')->nullable();
            $table->json('department_updates')->nullable();
            $table->json('issues_risks')->nullable();
            $table->json('management_support_required')->nullable();
            $table->json('tomorrow_plan')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('prepared_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('management_daily_reports');
    }
};
