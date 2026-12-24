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
        if (Schema::hasTable('project_checklists') && ! Schema::hasColumn('project_checklists', 'priority')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('project_checklists', 'manual_status') ? 'manual_status' : 'end_date';
                $table->string('priority', 20)->default('medium')->after($afterCol)->index();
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
        if (Schema::hasTable('project_checklists') && Schema::hasColumn('project_checklists', 'priority')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                $table->dropColumn('priority');
            });
        }
    }
};
