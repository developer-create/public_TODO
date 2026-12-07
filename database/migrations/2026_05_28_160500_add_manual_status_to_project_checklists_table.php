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
        if (! Schema::hasTable('project_checklists')) {
            return;
        }

        if (! Schema::hasColumn('project_checklists', 'manual_status')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                $table->string('manual_status', 40)->nullable()->after('project_lead_id');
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
        if (! Schema::hasTable('project_checklists')) {
            return;
        }

        if (Schema::hasColumn('project_checklists', 'manual_status')) {
            Schema::table('project_checklists', function (Blueprint $table) {
                $table->dropColumn('manual_status');
            });
        }
    }
};
