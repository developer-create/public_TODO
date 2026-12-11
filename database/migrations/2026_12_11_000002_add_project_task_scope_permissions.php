<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddProjectTaskScopePermissions extends Migration
{
    public function up()
    {
        $perms = [
            'project_checklist.view_my_assigned_tasks',
            'project_checklist.view_my_project_tasks',
            'project_checklist.view_location_project_tasks',
        ];
        foreach ($perms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
    }

    public function down()
    {
        // Keep permissions intact on rollback to avoid breaking assigned roles.
    }
}
