<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_daily_reports') && ! Schema::hasColumn('employee_daily_reports', 'shift_time')) {
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->string('shift_time', 100)->nullable()->after('report_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_daily_reports', 'shift_time')) {
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->dropColumn('shift_time');
            });
        }
    }
};
