<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('project_tasks')) {
            return;
        }

        if (Schema::hasColumn('project_tasks', 'start_date')) {
            DB::statement('ALTER TABLE `project_tasks` MODIFY `start_date` DATETIME NULL');
        }
        if (Schema::hasColumn('project_tasks', 'end_date')) {
            DB::statement('ALTER TABLE `project_tasks` MODIFY `end_date` DATETIME NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('project_tasks')) {
            return;
        }

        if (Schema::hasColumn('project_tasks', 'start_date')) {
            DB::statement('ALTER TABLE `project_tasks` MODIFY `start_date` DATE NULL');
        }
        if (Schema::hasColumn('project_tasks', 'end_date')) {
            DB::statement('ALTER TABLE `project_tasks` MODIFY `end_date` DATE NULL');
        }
    }
};
