<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AddProjectTaskCrudPermissions extends Migration
{
    public function up()
    {
        $perms = [
            'project_task.view',
            'project_task.create',
            'project_task.update',
            'project_task.delete',
        ];

        foreach ($perms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $legacyMap = [
            'project_checklist.view' => 'project_task.view',
            'project_checklist.create' => 'project_task.create',
            'project_checklist.update' => 'project_task.update',
            'project_checklist.delete' => 'project_task.delete',
        ];

        foreach (Role::with('permissions')->get() as $role) {
            foreach ($legacyMap as $oldPerm => $newPerm) {
                if ($role->hasPermissionTo($oldPerm) && ! $role->hasPermissionTo($newPerm)) {
                    $role->givePermissionTo($newPerm);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        // Keep permissions intact on rollback to avoid breaking assigned roles.
    }
}
