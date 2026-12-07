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
        Schema::table('project_task_tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('project_task_tickets', 'file_path')) {
                $table->string('file_path')->nullable()->after('brief_description');
            }
            if (! Schema::hasColumn('project_task_tickets', 'file_name')) {
                $table->string('file_name')->nullable()->after('file_path');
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
        Schema::table('project_task_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('project_task_tickets', 'file_name')) {
                $table->dropColumn('file_name');
            }
            if (Schema::hasColumn('project_task_tickets', 'file_path')) {
                $table->dropColumn('file_path');
            }
        });
    }
};
