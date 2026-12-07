<?php

namespace Modules\ResearchPaperReview\Http\Controllers;

use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Menu;

class DataController extends Controller
{
    public function modifyAdminMenu()
    {
        $module_util = new ModuleUtil;
        if (! $module_util->isModuleInstalled('ResearchPaperReview')) {
            return null;
        }
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        if (
            ! auth()->user()->can('superadmin')
            && ! in_array('research_paper_review.view_all', $direct_permissions, true)
            && ! in_array('research_paper_review.view_own', $direct_permissions, true)
            && ! in_array('research_paper_review.create', $direct_permissions, true)
            && ! in_array('research_paper_review.edit_all', $direct_permissions, true)
            && ! in_array('research_paper_review.edit_own', $direct_permissions, true)
            && ! in_array('research_paper_review.delete_all', $direct_permissions, true)
            && ! in_array('research_paper_review.delete_own', $direct_permissions, true)
        ) {
            return null;
        }

        Menu::modify('admin-sidebar-menu', function ($menu) {
            $menu->url(
                action([\Modules\ResearchPaperReview\Http\Controllers\ResearchPaperReviewController::class, 'index']),
                __('research_paper_review::lang.module_name'),
                ['icon' => 'fa fas fa-book', 'active' => request()->segment(1) == 'research-paper-review']
            )->order(81);
        });
    }
}
