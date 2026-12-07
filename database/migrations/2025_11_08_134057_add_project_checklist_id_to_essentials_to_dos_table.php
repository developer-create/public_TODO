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
        if (! Schema::hasTable('essentials_to_dos')) {
            return;
        }

        Schema::table('essentials_to_dos', function (Blueprint $table) {
            if (! Schema::hasColumn('essentials_to_dos', 'project_checklist_id')) {
                $table->unsignedInteger('project_checklist_id')->nullable()->after('business_id');
                $table->foreign('project_checklist_id')->references('id')->on('project_checklists')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('essentials_to_dos') || ! Schema::hasColumn('essentials_to_dos', 'project_checklist_id')) {
            return;
        }

        Schema::table('essentials_to_dos', function (Blueprint $table) {
            try {
                $table->dropForeign(['project_checklist_id']);
            } catch (\Throwable $e) {
                // Ignore if foreign key is missing.
            }
            $table->dropColumn('project_checklist_id');
        });
    }
};
