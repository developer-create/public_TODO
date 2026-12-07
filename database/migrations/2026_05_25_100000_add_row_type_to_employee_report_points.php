<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_report_points') && ! Schema::hasColumn('employee_report_points', 'row_type')) {
            Schema::table('employee_report_points', function (Blueprint $table) {
                $table->string('row_type', 20)->default('point')->after('employee_report_id');
            });
        }

        if (Schema::hasTable('employee_daily_report_items') && ! Schema::hasColumn('employee_daily_report_items', 'row_type')) {
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                $table->string('row_type', 20)->default('point')->after('employee_report_point_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_report_points', 'row_type')) {
            Schema::table('employee_report_points', function (Blueprint $table) {
                $table->dropColumn('row_type');
            });
        }

        if (Schema::hasColumn('employee_daily_report_items', 'row_type')) {
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                $table->dropColumn('row_type');
            });
        }
    }
};
