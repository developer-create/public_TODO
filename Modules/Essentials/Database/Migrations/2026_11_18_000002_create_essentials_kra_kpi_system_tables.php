<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEssentialsKraKpiSystemTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('essentials_designation_kras')) {
            Schema::create('essentials_designation_kras', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('business_id')->unsigned()->index();
                $table->integer('designation_id')->unsigned()->index();
                $table->string('kra_title');
                $table->text('kpi_title');
                $table->decimal('weight', 6, 2)->default(0);
                $table->text('target_description')->nullable();
                $table->string('frequency', 50)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('essentials_kpi_daily_logs')) {
            Schema::create('essentials_kpi_daily_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('business_id')->unsigned()->index();
                $table->integer('user_id')->unsigned()->index();
                $table->integer('designation_id')->unsigned()->nullable()->index();
                $table->integer('kra_kpi_id')->unsigned()->nullable()->index();
                $table->date('log_date')->index();
                $table->text('work_summary');
                $table->string('metric_achieved')->nullable();
                $table->decimal('completion_percent', 5, 2)->default(0);
                $table->decimal('self_score', 6, 2)->default(0);
                $table->decimal('manager_score', 6, 2)->nullable();
                $table->text('manager_remarks')->nullable();
                $table->integer('reviewed_by')->unsigned()->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('status', 30)->default('submitted');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('essentials_eod_reports')) {
            Schema::create('essentials_eod_reports', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('business_id')->unsigned()->index();
                $table->integer('user_id')->unsigned()->index();
                $table->date('report_date')->index();
                $table->integer('kpis_logged_count')->default(0);
                $table->integer('total_kpis_count')->default(0);
                $table->integer('tasks_completed_count')->default(0);
                $table->string('attendance_status', 50)->nullable();
                $table->decimal('kpi_score', 6, 2)->default(0);
                $table->decimal('manager_final_score', 6, 2)->nullable();
                $table->longText('summary_json')->nullable();
                $table->timestamp('generated_at')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'user_id', 'report_date'], 'eer_biz_user_date_unique');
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
        Schema::dropIfExists('essentials_eod_reports');
        Schema::dropIfExists('essentials_kpi_daily_logs');
        Schema::dropIfExists('essentials_designation_kras');
    }
}
