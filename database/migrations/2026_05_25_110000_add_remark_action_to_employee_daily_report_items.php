<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_daily_report_items')) {
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_daily_report_items', 'remark')) {
                    $table->text('remark')->nullable()->after('is_checked');
                }
                if (! Schema::hasColumn('employee_daily_report_items', 'action')) {
                    $table->text('action')->nullable()->after('remark');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_daily_report_items')) {
            Schema::table('employee_daily_report_items', function (Blueprint $table) {
                if (Schema::hasColumn('employee_daily_report_items', 'action')) {
                    $table->dropColumn('action');
                }
                if (Schema::hasColumn('employee_daily_report_items', 'remark')) {
                    $table->dropColumn('remark');
                }
            });
        }
    }
};
