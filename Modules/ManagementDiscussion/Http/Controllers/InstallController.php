<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use App\System;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class InstallController extends Controller
{
    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        ini_set('max_execution_time', 0);

        DB::statement('SET default_storage_engine=INNODB;');
        Artisan::call('module:migrate', ['module' => 'ManagementDiscussion', '--force' => true]);
        $this->ensurePermissions();
        if (empty(System::getProperty('managementdiscussion_version'))) {
            System::addProperty('managementdiscussion_version', config('management_discussion.module_version', '1.0.0'));
        }

        return redirect()
            ->action([\App\Http\Controllers\Install\ModulesController::class, 'index'])
            ->with('status', ['success' => 1, 'msg' => 'Management Discussion module installed successfully.']);
    }

    protected function ensurePermissions(): void
    {
        $names = [
            'management_discussion.view',
            'management_discussion.create',
            'management_discussion.update',
            'management_discussion.approve',
            'management_discussion.delete',
        ];
        foreach ($names as $name) {
            try {
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            } catch (\Throwable $e) {
            }
        }
        try {
            Role::where('name', 'like', '%Admin%')->get()->each(function ($admin) use ($names) {
                $admin->givePermissionTo($names);
            });
        } catch (\Throwable $e) {
        }
    }
}
