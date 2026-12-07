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
        Schema::table('project_checklists', function (Blueprint $table) {
            if (! Schema::hasColumn('project_checklists', 'project_description')) {
                $table->text('project_description')->nullable()->after('project_name');
            }
            if (! Schema::hasColumn('project_checklists', 'project_tags')) {
                $table->text('project_tags')->nullable()->after('project_description');
            }
            if (! Schema::hasColumn('project_checklists', 'project_file_path')) {
                $table->string('project_file_path')->nullable()->after('project_tags');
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
        Schema::table('project_checklists', function (Blueprint $table) {
            if (Schema::hasColumn('project_checklists', 'project_file_path')) {
                $table->dropColumn('project_file_path');
            }
            if (Schema::hasColumn('project_checklists', 'project_tags')) {
                $table->dropColumn('project_tags');
            }
            if (Schema::hasColumn('project_checklists', 'project_description')) {
                $table->dropColumn('project_description');
            }
        });
    }
};
