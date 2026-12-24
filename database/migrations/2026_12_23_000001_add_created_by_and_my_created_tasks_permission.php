<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('project_tasks') && ! Schema::hasColumn('project_tasks', 'created_by')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->unsignedInteger('created_by')->nullable()->after('user_id')->index();
            });

            // Best-effort backfill for tasks synced from Essentials To-Do items.
            if (Schema::hasTable('essentials_to_dos') && Schema::hasColumn('essentials_to_dos', 'created_by')) {
                DB::statement('UPDATE project_tasks pt INNER JOIN essentials_to_dos t ON t.id = pt.todo_id SET pt.created_by = t.created_by WHERE pt.created_by IS NULL AND t.created_by IS NOT NULL');
            }
        }

        Permission::firstOrCreate([
            'name' => 'project_checklist.view_my_and_created_tasks',
            'guard_name' => 'web',
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'created_by')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn('created_by');
            });
        }
    }
};
