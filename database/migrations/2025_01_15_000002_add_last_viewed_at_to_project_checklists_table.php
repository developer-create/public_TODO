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
        if (! Schema::hasTable('project_checklists') || Schema::hasColumn('project_checklists', 'last_viewed_at')) {
            return;
        }

        Schema::table('project_checklists', function (Blueprint $table) {
            $table->timestamp('last_viewed_at')->nullable()->after('project_lead_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('project_checklists') || ! Schema::hasColumn('project_checklists', 'last_viewed_at')) {
            return;
        }

        Schema::table('project_checklists', function (Blueprint $table) {
            $table->dropColumn('last_viewed_at');
        });
    }
};

