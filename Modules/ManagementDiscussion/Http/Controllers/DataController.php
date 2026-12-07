<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use Illuminate\Routing\Controller;
use Menu;

class DataController extends Controller
{
    public function user_permissions()
    {
        return [
            ['value' => 'management_discussion.view', 'label' => __('management_discussion::lang.permission_view'), 'default' => false],
            ['value' => 'management_discussion.create', 'label' => __('management_discussion::lang.permission_create'), 'default' => false],
            ['value' => 'management_discussion.update', 'label' => __('management_discussion::lang.permission_update'), 'default' => false],
            ['value' => 'management_discussion.approve', 'label' => __('management_discussion::lang.permission_approve'), 'default' => false],
            ['value' => 'management_discussion.delete', 'label' => __('management_discussion::lang.permission_delete'), 'default' => false],
        ];
    }

    /**
     * Self-register sidebar so the module works after drop-in install
     * without editing host AdminSidebarMenu.php.
     */
    public function modifyAdminMenu()
    {
        if (! auth()->check()) {
            return;
        }

        $module_util = new \App\Utils\ModuleUtil();
        if (! $module_util->isModuleInstalled('ManagementDiscussion')) {
            return;
        }

        if (class_exists('Module') && ! \Module::isEnabled('ManagementDiscussion')) {
            return;
        }

        $user = auth()->user();
        $can = $user->can('superadmin')
            || $user->can('management_discussion.view')
            || $user->can('project_checklist.view');

        if (! $can) {
            return;
        }

        $seg1 = request()->segment(1);
        $seg2 = request()->segment(2);

        Menu::modify('admin-sidebar-menu', function ($menu) use ($seg1, $seg2) {
            if (empty($menu)) {
                return;
            }
            $menu->dropdown(
                'Management Discussion',
                function ($md) use ($seg1, $seg2) {
                    try {
                        $dashboardUrl = action([\Modules\ManagementDiscussion\Http\Controllers\DashboardController::class, 'index']);
                        $discussionsUrl = action([\Modules\ManagementDiscussion\Http\Controllers\DiscussionController::class, 'index']);
                        $decisionsUrl = action([\Modules\ManagementDiscussion\Http\Controllers\DecisionController::class, 'index']);
                        $tasksUrl = action([\Modules\ManagementDiscussion\Http\Controllers\TaskListController::class, 'index']);
                        $reportUrl = action([\Modules\ManagementDiscussion\Http\Controllers\ReportController::class, 'show'], ['daily']);
                    } catch (\Throwable $e) {
                        $dashboardUrl = url('management-discussion/dashboard');
                        $discussionsUrl = url('management-discussion/discussions');
                        $decisionsUrl = url('management-discussion/decisions');
                        $tasksUrl = url('management-discussion/tasks');
                        $reportUrl = url('management-discussion/reports/daily');
                    }

                    $md->url(
                        $dashboardUrl,
                        'Discussion Board',
                        ['icon' => 'fa fas fa-tachometer-alt', 'active' => $seg1 == 'management-discussion' && $seg2 == 'dashboard']
                    );
                    $md->url(
                        $discussionsUrl,
                        'Discussions',
                        ['icon' => 'fa fas fa-comments', 'active' => $seg1 == 'management-discussion' && $seg2 == 'discussions']
                    );
                    $md->url(
                        $decisionsUrl,
                        'Decisions',
                        ['icon' => 'fa fas fa-gavel', 'active' => $seg1 == 'management-discussion' && $seg2 == 'decisions']
                    );
                    $md->url(
                        $decisionsUrl . '?status=pending',
                        'Pending Approvals',
                        ['icon' => 'fa fas fa-thumbs-up', 'active' => $seg1 == 'management-discussion' && request()->query('status') == 'pending']
                    );
                    $md->url(
                        $tasksUrl . '?filter=due',
                        'Due Today',
                        ['icon' => 'fa fas fa-calendar-day', 'active' => $seg2 == 'tasks' && request()->query('filter') == 'due']
                    );
                    $md->url(
                        $tasksUrl . '?filter=overdue',
                        'Overdue Tasks',
                        ['icon' => 'fa fas fa-clock', 'active' => request()->query('filter') == 'overdue']
                    );
                    $md->url(
                        $reportUrl,
                        'Daily Report',
                        ['icon' => 'fa fas fa-file-alt', 'active' => $seg2 == 'reports']
                    );
                },
                ['icon' => 'fa fas fa-comments', 'active' => $seg1 == 'management-discussion']
            )->order(55);
        });
    }
}
