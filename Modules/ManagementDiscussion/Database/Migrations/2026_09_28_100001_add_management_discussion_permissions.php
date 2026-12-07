<?php

use App\System;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up()
    {
        $permissions = [
            'management_discussion.view',
            'management_discussion.create',
            'management_discussion.update',
            'management_discussion.approve',
            'management_discussion.delete',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['name' => $name, 'guard_name' => 'web']
            );
        }

        try {
            Role::where('name', 'like', '%Admin%')->get()->each(function ($admin) use ($permissions) {
                $admin->givePermissionTo($permissions);
            });
        } catch (\Throwable $e) {
        }

        if (empty(System::getProperty('managementdiscussion_version'))) {
            System::addProperty('managementdiscussion_version', '1.0.0');
        }
    }

    public function down()
    {
        Permission::whereIn('name', [
            'management_discussion.view',
            'management_discussion.create',
            'management_discussion.update',
            'management_discussion.approve',
            'management_discussion.delete',
        ])->delete();
    }
};
