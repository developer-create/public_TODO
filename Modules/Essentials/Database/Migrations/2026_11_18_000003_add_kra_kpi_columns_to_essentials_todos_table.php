<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddKraKpiColumnsToEssentialsTodosTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('essentials_todos')) {
            Schema::table('essentials_todos', function (Blueprint $table) {
                if (! Schema::hasColumn('essentials_todos', 'kra_kpi_id')) {
                    $table->integer('kra_kpi_id')->unsigned()->nullable()->index();
                }
                if (! Schema::hasColumn('essentials_todos', 'kpi_metric_achieved')) {
                    $table->string('kpi_metric_achieved')->nullable();
                }
                if (! Schema::hasColumn('essentials_todos', 'kpi_completion_percent')) {
                    $table->decimal('kpi_completion_percent', 5, 2)->nullable();
                }
            });
        }

        if (Schema::hasTable('essentials_kpi_daily_logs')) {
            Schema::table('essentials_kpi_daily_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('essentials_kpi_daily_logs', 'todo_id')) {
                    $table->integer('todo_id')->unsigned()->nullable()->index();
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('essentials_todos')) {
            Schema::table('essentials_todos', function (Blueprint $table) {
                foreach (['kra_kpi_id', 'kpi_metric_achieved', 'kpi_completion_percent'] as $col) {
                    if (Schema::hasColumn('essentials_todos', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('essentials_kpi_daily_logs')) {
            Schema::table('essentials_kpi_daily_logs', function (Blueprint $table) {
                if (Schema::hasColumn('essentials_kpi_daily_logs', 'todo_id')) {
                    $table->dropColumn('todo_id');
                }
            });
        }
    }
}
