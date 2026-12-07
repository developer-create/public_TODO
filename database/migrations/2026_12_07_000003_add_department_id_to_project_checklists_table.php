<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDepartmentIdToProjectChecklistsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('project_checklists')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                if (! Schema::hasColumn('project_checklists', 'department_id')) {
                    $table->unsignedInteger('department_id')->nullable()->after('project_lead_id')->index();
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('project_checklists')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                if (Schema::hasColumn('project_checklists', 'department_id')) {
                    $table->dropColumn('department_id');
                }
            });
        }
    }
}
