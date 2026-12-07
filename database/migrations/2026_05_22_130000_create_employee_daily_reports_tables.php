<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_daily_reports', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_checklist_id');
            $table->date('report_date')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('business_id');
            $table->index(['business_id', 'user_id']);
            $table->foreign('role_checklist_id')
                ->references('id')
                ->on('role_checklists')
                ->restrictOnDelete();
        });

        Schema::create('employee_daily_report_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_daily_report_id');
            $table->unsignedInteger('role_checklist_point_id');
            $table->text('point_text')->nullable();
            $table->boolean('is_checked')->default(false);
            $table->timestamps();
            $table->foreign('employee_daily_report_id')
                ->references('id')
                ->on('employee_daily_reports')
                ->cascadeOnDelete();
            $table->foreign('role_checklist_point_id')
                ->references('id')
                ->on('role_checklist_points')
                ->restrictOnDelete();
            $table->index(['employee_daily_report_id', 'role_checklist_point_id'], 'edr_items_report_point_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_daily_report_items');
        Schema::dropIfExists('employee_daily_reports');
    }
};
