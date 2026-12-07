<?php

namespace Modules\CertificateOfAnalysis\Http\Controllers;

use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Menu;

class DataController extends Controller
{
    public function modifyAdminMenu()
    {
        $module_util = new ModuleUtil;
        if (! $module_util->isModuleInstalled('CertificateOfAnalysis')) {
            return null;
        }
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        if (
            ! auth()->user()->can('superadmin')
            && ! in_array('certificate_of_analysis.view_all', $direct_permissions, true)
            && ! in_array('certificate_of_analysis.view_own', $direct_permissions, true)
            && ! in_array('certificate_of_analysis.create', $direct_permissions, true)
            && ! in_array('certificate_of_analysis.edit_all', $direct_permissions, true)
            && ! in_array('certificate_of_analysis.edit_own', $direct_permissions, true)
            && ! in_array('certificate_of_analysis.delete_all', $direct_permissions, true)
            && ! in_array('certificate_of_analysis.delete_own', $direct_permissions, true)
        ) {
            return null;
        }

        Menu::modify('admin-sidebar-menu', function ($menu) {
            $menu->url(
                action([\Modules\CertificateOfAnalysis\Http\Controllers\CertificateOfAnalysisController::class, 'index']),
                __('certificate_of_analysis::lang.module_name'),
                ['icon' => 'fa fas fa-certificate', 'active' => request()->segment(1) == 'certificate-of-analysis']
            )->order(82);
        });
    }
}
