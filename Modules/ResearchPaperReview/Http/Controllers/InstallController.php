<?php

namespace Modules\ResearchPaperReview\Http\Controllers;

use App\System;
use Illuminate\Http\Response;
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

        $version = System::getProperty('researchpaperreview_version');
        if (empty($version)) {
            DB::statement('SET default_storage_engine=INNODB;');
            Artisan::call('module:migrate', ['module' => 'ResearchPaperReview', '--force' => true]);
            if (empty(System::getProperty('researchpaperreview_version'))) {
                System::addProperty('researchpaperreview_version', config('research_paper_review.module_version', '1.0.0'));
            }
        }

        return redirect()
            ->action([\App\Http\Controllers\Install\ModulesController::class, 'index'])
            ->with('status', ['success' => 1, 'msg' => 'Research Paper Review module installed successfully.']);
    }
}
