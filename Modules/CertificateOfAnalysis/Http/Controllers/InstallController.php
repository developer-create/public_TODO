<?php

namespace Modules\CertificateOfAnalysis\Http\Controllers;

use App\System;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class InstallController extends Controller
{
    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        ini_set('max_execution_time', 0);

        $version = System::getProperty('certificateofanalysis_version');
        if (empty($version)) {
            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'CertificateOfAnalysis', '--force' => true]);
            if (empty(System::getProperty('certificateofanalysis_version'))) {
                System::addProperty('certificateofanalysis_version', config('certificate_of_analysis.module_version', '1.0.0'));
            }
        }

        return redirect()
            ->action([\App\Http\Controllers\Install\ModulesController::class, 'index'])
            ->with('status', ['success' => 1, 'msg' => 'Certificate of Analysis module installed successfully.']);
    }
}
