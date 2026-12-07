<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_daily_reports') && ! Schema::hasColumn('employee_daily_reports', 'department_id')) {
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->unsignedInteger('department_id')->nullable()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_daily_reports', 'department_id')) {
            Schema::table('employee_daily_reports', function (Blueprint $table) {
                $table->dropColumn('department_id');
            });
        }
    }
};
