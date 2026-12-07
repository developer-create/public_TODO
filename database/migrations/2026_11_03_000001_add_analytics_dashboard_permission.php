<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $permission = Permission::firstOrCreate(
            ['name' => 'analytics_dashboard.view', 'guard_name' => 'web'],
            ['name' => 'analytics_dashboard.view', 'guard_name' => 'web']
        );

        // Assign permission to all existing Admin roles so admin can access immediately
        $admin_roles = Role::where('name', 'like', 'Admin%')->get();
        foreach ($admin_roles as $role) {
            $role->givePermissionTo($permission);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Permission::where('name', 'analytics_dashboard.view')->delete();
    }
};

