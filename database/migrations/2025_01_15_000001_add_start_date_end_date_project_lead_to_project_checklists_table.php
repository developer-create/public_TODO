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

        Schema::table('project_checklists', function (Blueprint $table) {
            if (! Schema::hasColumn('project_checklists', 'start_date')) {
                $table->date('start_date')->nullable()->after('project_name');
            }
            if (! Schema::hasColumn('project_checklists', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('project_checklists', 'project_lead_id')) {
                $table->unsignedInteger('project_lead_id')->nullable()->after('end_date');
                $table->foreign('project_lead_id')->references('id')->on('users')->onDelete('set null');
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
        if (! Schema::hasTable('project_checklists')) {
            return;
        }

        Schema::table('project_checklists', function (Blueprint $table) {
            if (Schema::hasColumn('project_checklists', 'project_lead_id')) {
                try {
                    $table->dropForeign(['project_lead_id']);
                } catch (\Throwable $e) {
                    // Ignore if foreign key does not exist.
                }
            }
            $drop_columns = [];
            foreach (['start_date', 'end_date', 'project_lead_id'] as $column) {
                if (Schema::hasColumn('project_checklists', $column)) {
                    $drop_columns[] = $column;
                }
            }
            if (! empty($drop_columns)) {
                $table->dropColumn($drop_columns);
            }
        });
    }
};

