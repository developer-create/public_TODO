<?php

namespace App\Http\Middleware;

use App\Utils\ModuleUtil;
use Closure;
use Menu;

class AdminSidebarMenu
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if ($request->ajax()) {
            return $next($request);
        }

        Menu::create('admin-sidebar-menu', function ($menu) {
            $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];

            $common_settings = ! empty(session('business.common_settings')) ? session('business.common_settings') : [];
            $pos_settings = ! empty(session('business.pos_settings')) ? json_decode(session('business.pos_settings'), true) : [];

            $is_admin = auth()->user()->hasRole('Admin#'.session('business.id')) ? true : false;
            $moduleUtil = new ModuleUtil();

            //Alerts (top of left sidebar for every employee & user)
            $alerts_unread_count = auth()->check() ? \App\Utils\AlertVisibilityUtil::countVisibleUnread(auth()->user()) : 0;
            $alerts_badge_class = $alerts_unread_count > 0 ? 'label-warning' : 'label-default';
            $alerts_title = 'Alerts <span class="label ' . $alerts_badge_class . ' pull-right akalp-alerts-sidebar-badge" style="font-size:11px;padding:2px 6px;border-radius:6px;margin-top:2px;">' . $alerts_unread_count . '</span>';
            $menu->url(action([\App\Http\Controllers\AlertsController::class, 'index']), $alerts_title, ['icon' => 'fa fas fa-bell', 'active' => request()->segment(1) == 'alerts'])->order(4);

            //Tutorials
            if ($is_admin || auth()->user()->hasAnyPermission(['tutorial.view', 'tutorial.create', 'tutorial.update', 'tutorial.delete'])) {
                $menu->url(
                    action([\App\Http\Controllers\TutorialController::class, 'index']),
                    __('Tutorials'),
                    ['icon' => 'fa fas fa-play-circle', 'active' => request()->segment(1) == 'tutorials']
                )->order(4);
            }

            //Home
            $menu->url(action([\App\Http\Controllers\HomeController::class, 'index']), __('home.home'), ['icon' => 'fa fas fa-tachometer-alt', 'active' => request()->segment(1) == 'home'])->order(5);

            //AI Chat
            $menu->url(action([\App\Http\Controllers\AIChatController::class, 'index']), __('AI Chat'), ['icon' => 'fa fas fa-robot', 'active' => request()->segment(1) == 'ai-chat'])->order(6);

            //User management dropdown
            if (auth()->user()->can('user.view') || auth()->user()->can('user.create') || auth()->user()->can('roles.view')) {
                $menu->dropdown(
                    __('user.user_management'),
                    function ($sub) {
                        if (auth()->user()->can('user.view')) {
                            $sub->url(
                                action([\App\Http\Controllers\ManageUserController::class, 'index']),
                                __('user.users'),
                                ['icon' => 'fa fas fa-user', 'active' => request()->segment(1) == 'users']
                            );
                        }
                        if (auth()->user()->can('roles.view')) {
                            $sub->url(
                                action([\App\Http\Controllers\RoleController::class, 'index']),
                                __('user.roles'),
                                ['icon' => 'fa fas fa-briefcase', 'active' => request()->segment(1) == 'roles']
                            );
                        }
                         if (auth()->user()->can('user.create')) {
                             $sub->url(
                                 action([\App\Http\Controllers\SalesCommissionAgentController::class, 'index']),
                                 __('lang_v1.sales_commission_agents'),
                                 ['icon' => 'fa fas fa-handshake', 'active' => request()->segment(1) == 'sales-commission-agents']
                             );
                         }
                    },
                    ['icon' => 'fa fas fa-users']
                )->order(10);
            }

            // Ecommerce (single unified entry like HRM — clicking opens Ecommerce Dashboard with full top header)
            $ecom_crm_permissions = [
                'ecommerce.dashboard', 'ecommerce.leads', 'ecommerce.buyers', 'ecommerce.followups',
                'ecommerce.product_artisan', 'ecommerce.catalogue_samples', 'ecommerce.quotations',
                'ecommerce.sales_orders', 'ecommerce.dispatch', 'ecommerce.payments', 'ecommerce.returns',
                'ecommerce.manage',
            ];
            $can_access_ecommerce = $is_admin
                || auth()->user()->hasAnyPermission(array_merge($ecom_crm_permissions, [
                    'supplier.view', 'customer.view', 'supplier.view_own', 'customer.view_own',
                    'product.view', 'product.create', 'brand.view', 'unit.view', 'category.view', 'brand.create', 'unit.create', 'category.create',
                    'purchase.view', 'purchase.create', 'purchase.update', 'view_own_purchase',
                    'sell.view', 'sell.create', 'direct_sell.access', 'view_own_sell_only', 'view_commission_agent_sell',
                    'access_shipping', 'access_own_shipping', 'access_commission_agent_shipping', 'access_sell_return',
                    'direct_sell.view', 'direct_sell.update', 'access_own_sell_return',
                    'all_expense.access', 'view_own_expense',
                    'account.access',
                    'manufacturing.access_recipe', 'manufacturing.access_production',
                    'analytics_dashboard.view', 'purchase_n_sell_report.view', 'contacts_report.view',
                    'stock_report.view', 'tax_report.view', 'stock_reportproduct.view',
                    'trending_product_report.view', 'dead_product_report.view',
                    'sales_representative.view', 'register_report.view', 'expense_report.view',
                ]));

            if ($can_access_ecommerce) {
                $ecom_active_segments = [
                    'ecommerce', 'contacts', 'customer-group',
                    'products', 'product-costings', 'update-product-price', 'labels', 'variation-templates',
                    'import-products', 'import-opening-stock', 'selling-price-group', 'units', 'brands', 'warranties',
                    'manufacturing',
                    'purchases', 'purchase-requisition', 'purchase-order', 'purchase-return',
                    'sells', 'pos', 'sales-order', 'sell-return', 'shipments', 'discount', 'subscriptions', 'import-sales',
                    'stock-transfers', 'stock-adjustments',
                    'expenses', 'expense-categories',
                    'account',
                    'reports', 'analytics-dashboard',
                ];
                $is_ecom_active = in_array(request()->segment(1), $ecom_active_segments, true)
                    || (request()->segment(1) == 'taxonomies' && request()->get('type') == 'product');

                $menu->dropdown(
                    __('Ecommerce'),
                    function ($sub) use ($is_admin) {
                        $u = auth()->user();
                        $added = 0;
                        if ($is_admin || $u->can('ecommerce.dashboard')) {
                            $sub->url(route('ecommerce.dashboard'), 'Dashboard', ['icon' => 'fa fas fa-home', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'dashboard']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.leads')) {
                            $sub->url(route('ecommerce.leads'), 'Lead & Enquiry Inbox', ['icon' => 'fa fas fa-envelope-open-text', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'leads']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.buyers')) {
                            $sub->url(route('ecommerce.buyers'), 'Customer & Buyer Master', ['icon' => 'fa fas fa-users', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'buyers']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.followups')) {
                            $sub->url(route('ecommerce.followups'), 'Follow-up & Tasks', ['icon' => 'fa fas fa-check-square', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'followups']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.product_artisan')) {
                            $sub->url(route('ecommerce.product-artisan'), 'Product & Artisan Link', ['icon' => 'fa fas fa-tag', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'product-artisan']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.catalogue_samples')) {
                            $sub->url(route('ecommerce.catalogue-samples'), 'Catalogue & Samples', ['icon' => 'fa fas fa-book-open', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'catalogue-samples']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.quotations')) {
                            $sub->url(route('ecommerce.quotations'), 'Quotation & Approval', ['icon' => 'fa fas fa-file-invoice', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'quotations']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.sales_orders')) {
                            $sub->url(route('ecommerce.sales-orders'), 'Sales Order Tracking', ['icon' => 'fa fas fa-box', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'sales-orders']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.dispatch')) {
                            $sub->url(route('ecommerce.dispatch'), 'Dispatch & Delivery', ['icon' => 'fa fas fa-truck', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'dispatch']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.payments')) {
                            $sub->url(route('ecommerce.payments'), 'Payments & Collections', ['icon' => 'fa fas fa-coins', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'payments']);
                            $added++;
                        }
                        if ($is_admin || $u->can('ecommerce.returns')) {
                            $sub->url(route('ecommerce.returns'), 'Returns & Repeat Sales', ['icon' => 'fa fas fa-sync-alt', 'active' => request()->segment(1) == 'ecommerce' && request()->segment(2) == 'returns']);
                            $added++;
                        }
                        // Fallback if role only has POS/ERP permissions (Products/Sell/Purchases/etc.) without CRM permissions
                        if ($added === 0) {
                            if ($u->can('product.view') || $u->can('product.create')) {
                                $sub->url(action([\App\Http\Controllers\ProductController::class, 'index']), __('sale.products'), ['icon' => 'fa fas fa-cubes', 'active' => request()->segment(1) == 'products']);
                            } elseif ($u->can('sell.view') || $u->can('direct_sell.access') || $u->can('view_own_sell_only')) {
                                $sub->url(action([\App\Http\Controllers\SellController::class, 'index']), __('sale.sells'), ['icon' => 'fa fas fa-arrow-circle-up', 'active' => request()->segment(1) == 'sells']);
                            } elseif ($u->can('purchase.view') || $u->can('view_own_purchase')) {
                                $sub->url(action([\App\Http\Controllers\PurchaseController::class, 'index']), __('purchase.purchases'), ['icon' => 'fa fas fa-arrow-circle-down', 'active' => request()->segment(1) == 'purchases']);
                            } elseif ($u->can('customer.view') || $u->can('customer.view_own')) {
                                $sub->url(action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'customer']), __('contact.contacts'), ['icon' => 'fa fas fa-address-book', 'active' => request()->segment(1) == 'contacts']);
                            } elseif ($u->can('all_expense.access') || $u->can('view_own_expense')) {
                                $sub->url(action([\App\Http\Controllers\ExpenseController::class, 'index']), __('expense.expenses'), ['icon' => 'fa fas fa-minus-circle', 'active' => request()->segment(1) == 'expenses']);
                            } else {
                                $sub->url(action([\App\Http\Controllers\ReportController::class, 'getProfitLoss']), __('report.reports'), ['icon' => 'fa fas fa-chart-bar', 'active' => request()->segment(1) == 'reports']);
                            }
                        }
                    },
                    ['icon' => 'fa fas fa-shopping-cart', 'active' => $is_ecom_active, 'id' => 'tour_step4']
                )->order(15);
            }

            // Expenses
            if (auth()->user()->can('all_expense.access') || auth()->user()->can('view_own_expense')) {
                $menu->dropdown(
                    __('expense.expenses'),
                    function ($sub) {
                        $sub->url(
                            action([\App\Http\Controllers\ExpenseController::class, 'index']),
                            __('expense.list_expenses'),
                            ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'expenses' && request()->segment(2) == null]
                        );
                        if (auth()->user()->can('expense.add')) {
                            $sub->url(
                                action([\App\Http\Controllers\ExpenseController::class, 'create']),
                                __('expense.add_expense'),
                                ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'expenses' && request()->segment(2) == 'create']
                            );
                        }
                        if (auth()->user()->can('expense.add') || auth()->user()->can('expense.edit')) {
                            $sub->url(
                                action([\App\Http\Controllers\ExpenseCategoryController::class, 'index']),
                                __('expense.expense_categories'),
                                ['icon' => 'fa fas fa-circle', 'active' => request()->segment(1) == 'expense-categories']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-minus-circle', 'active' => in_array(request()->segment(1), ['expenses', 'expense-categories'])]
                )->order(45);
            }

            // Reports (Daily Report Details, Recent EOD Performance Reports, EOD Performance Reports & Scoring)
            if (auth()->check()) {
                $menu->url(
                    route('hrm.eod-reports.index'),
                    __('Reports'),
                    [
                        'icon' => 'fa fas fa-file-alt',
                        'active' => request()->segment(1) == 'hrm' && request()->segment(2) == 'eod-reports',
                    ]
                )->order(46);
            }

            // Projects & Tasks
            if (auth()->user()->can('project_checklist.view') || auth()->user()->can('project_checklist.create') || auth()->user()->can('project_task.view') || auth()->user()->can('project_task.create')) {
                $menu->dropdown(
                    __('Projects'),
                    function ($sub) {
                        if (auth()->user()->can('project_checklist.view') || auth()->user()->can('project_checklist.create')) {
                            $sub->url(
                                action([\App\Http\Controllers\ProjectChecklistController::class, 'dashboard']),
                                __('Project Dashboard'),
                                ['icon' => 'fa fas fa-chart-pie', 'active' => request()->segment(1) == 'project-checklists' && request()->segment(2) == 'dashboard']
                            );
                            $sub->url(
                                action([\App\Http\Controllers\ProjectChecklistController::class, 'index']),
                                __('Project Checklist'),
                                ['icon' => 'fa fas fa-list', 'active' => request()->segment(1) == 'project-checklists' && request()->segment(2) == null]
                            );
                        }
                        if (auth()->user()->can('project_task.view')) {
                            $sub->url(
                                action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']),
                                __('All Tasks'),
                                ['icon' => 'fa fas fa-tasks', 'active' => request()->segment(1) == 'project-tasks']
                            );
                        }
                        if (auth()->user()->can('project_task.create')) {
                            $sub->url(
                                '#global-add-task',
                                __('Add Task'),
                                ['icon' => 'fa fas fa-plus-circle', 'id' => 'sidebar_quick_add_task_link']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-check-square', 'id' => 'projects_menu']
                )->order(46);
            }

            // Department Checklists (HR / Admin / Operations + Combined Monthly Report)
            if (class_exists(\App\Utils\DepartmentChecklistUtil::class) && \App\Utils\DepartmentChecklistUtil::userCanAnyChecklistAccess(auth()->user(), (int) session('business.id'))) {
                $__allowedChkDepts = \App\Utils\DepartmentChecklistUtil::getAllowedDepartmentsForUser(auth()->user(), (int) session('business.id'));
                $menu->dropdown(
                    __('Checklists'),
                    function ($sub) use ($is_admin, $__allowedChkDepts) {
                        $sub->url(
                            route('checklists.index'),
                            __('All Checklists'),
                            ['icon' => 'fa fas fa-clipboard-list', 'active' => request()->segment(1) == 'checklists' && ! in_array(request()->segment(2), ['create', 'combined-report']) && ! request()->filled('department')]
                        );
                        if ($is_admin || in_array('HR', $__allowedChkDepts, true)) {
                            $sub->url(
                                route('checklists.index', ['department' => 'HR']),
                                __('HR Checklist'),
                                ['icon' => 'fa fas fa-users', 'active' => request()->segment(1) == 'checklists' && request()->input('department') === 'HR']
                            );
                        }
                        if ($is_admin || in_array('Admin', $__allowedChkDepts, true)) {
                            $sub->url(
                                route('checklists.index', ['department' => 'Admin']),
                                __('Admin Checklist'),
                                ['icon' => 'fa fas fa-building', 'active' => request()->segment(1) == 'checklists' && request()->input('department') === 'Admin']
                            );
                        }
                        if ($is_admin || in_array('Operations', $__allowedChkDepts, true)) {
                            $sub->url(
                                route('checklists.index', ['department' => 'Operations']),
                                __('Operations Checklist'),
                                ['icon' => 'fa fas fa-cogs', 'active' => request()->segment(1) == 'checklists' && request()->input('department') === 'Operations']
                            );
                        }
                        if ($is_admin || auth()->user()->can('dept_checklist.view_all') || auth()->user()->can('dept_checklist.combined_report')) {
                            $sub->url(
                                route('checklists.combined-report'),
                                __('Combined Monthly Report'),
                                ['icon' => 'fa fas fa-chart-bar', 'active' => request()->segment(1) == 'checklists' && request()->segment(2) == 'combined-report']
                            );
                        }
                        if ($is_admin || auth()->user()->can('dept_checklist.create')) {
                            $sub->url(
                                route('checklists.create'),
                                __('Add Checklist'),
                                ['icon' => 'fa fas fa-plus-circle', 'active' => request()->segment(1) == 'checklists' && request()->segment(2) == 'create']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-clipboard-check', 'id' => 'department_checklists_menu']
                )->order(46);
            }

            // Research Paper Review module (user-wise permissions)
             $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
            if (
                class_exists(\Modules\ResearchPaperReview\Http\Controllers\ResearchPaperReviewController::class)
                && (
                    auth()->user()->can('superadmin')
                    || in_array('research_paper_review.view_all', $direct_permissions, true)
                    || in_array('research_paper_review.view_own', $direct_permissions, true)
                    || in_array('research_paper_review.create', $direct_permissions, true)
                    || in_array('research_paper_review.edit_all', $direct_permissions, true)
                    || in_array('research_paper_review.edit_own', $direct_permissions, true)
                    || in_array('research_paper_review.delete_all', $direct_permissions, true)
                    || in_array('research_paper_review.delete_own', $direct_permissions, true)
                )
            ) {
                $menu->url(
                    url('research-paper-review'),
                    __('research_paper_review::lang.module_name'),
                    ['icon' => 'fa fas fa-book', 'active' => request()->segment(1) == 'research-paper-review']
                )->order(47);
            }

            // Certificate of Analysis module (user-wise permissions)
            if (
                class_exists(\Modules\CertificateOfAnalysis\Http\Controllers\CertificateOfAnalysisController::class)
                && (
                    auth()->user()->can('superadmin')
                    || in_array('certificate_of_analysis.view_all', $direct_permissions, true)
                    || in_array('certificate_of_analysis.view_own', $direct_permissions, true)
                    || in_array('certificate_of_analysis.create', $direct_permissions, true)
                    || in_array('certificate_of_analysis.edit_all', $direct_permissions, true)
                    || in_array('certificate_of_analysis.edit_own', $direct_permissions, true)
                    || in_array('certificate_of_analysis.delete_all', $direct_permissions, true)
                    || in_array('certificate_of_analysis.delete_own', $direct_permissions, true)
                )
            ) {
                $menu->url(
                    url('certificate-of-analysis'),
                    __('certificate_of_analysis::lang.module_name'),
                    ['icon' => 'fa fas fa-certificate', 'active' => request()->segment(1) == 'certificate-of-analysis']
                )->order(48);
            }
          
            // Payment Accounts and Reports are now grouped under the Ecommerce top header (nav_ecommerce.blade.php)

            // if ($is_admin || auth()->user()->can('management_daily_report.access')) {
            //     $menu->url(
            //         action([\App\Http\Controllers\ManagementDailyReportController::class, 'index']),
            //         'Management Daily Report',
            //         ['icon' => 'fa fas fa-clipboard-list', 'active' => request()->segment(1) == 'management-daily-reports']
            //     )->order(59);
            // }

            // if ($is_admin || auth()->user()->can('employee_report.access')) {
            //     $menu->dropdown(
            //         'Employee Report',
            //         function ($sub) {
            //             $sub->url(
            //                 action([\App\Http\Controllers\EmployeeReportController::class, 'index']),
            //                 'Employee Reports',
            //                 ['icon' => 'fa fas fa-tasks', 'active' => request()->segment(1) == 'employee-reports']
            //             );
            //             $sub->url(
            //                 action([\App\Http\Controllers\EmployeeDailyReportController::class, 'index']),
            //                 'Employee Daily Report',
            //                 ['icon' => 'fa fas fa-clipboard-check', 'active' => request()->segment(1) == 'employee-daily-reports']
            //             );
            //         },
            //         ['icon' => 'fa fas fa-tasks', 'active' => in_array(request()->segment(1), ['employee-reports', 'employee-daily-reports'], true)]
            //     )->order(59);
            // }

            // if ($is_admin || auth()->user()->can('formulation.access')) {
            //     $menu->dropdown(
            //         'Formulation',
            //         function ($sub) {
            //             $sub->url(
            //                 route('formulation.master-data.index'),
            //                 'Master Data',
            //                 ['icon' => 'fa fas fa-database', 'active' => request()->segment(2) == 'master-data']
            //             );
            //             $sub->url(
            //                 route('formulation.raw-materials.index'),
            //                 'Raw Materials',
            //                 ['icon' => 'fa fas fa-seedling', 'active' => request()->segment(2) == 'raw-materials']
            //             );
            //             $sub->url(
            //                 route('formulation.formulas.index'),
            //                 'Formulas',
            //                 ['icon' => 'fa fas fa-flask', 'active' => request()->segment(2) == 'formulas']
            //             );
            //         },
            //         ['icon' => 'fa fas fa-balance-scale', 'active' => request()->segment(1) == 'formulation']
            //     )->order(58);
            // }

            //Backup menu
            if (auth()->user()->can('backup')) {
                $menu->url(action([\App\Http\Controllers\BackUpController::class, 'index']), __('lang_v1.backup'), ['icon' => 'fa fas fa-hdd', 'active' => request()->segment(1) == 'backup'])->order(60);
            }

            //Modules menu
            if (auth()->user()->can('manage_modules')) {
                $menu->url(action([\App\Http\Controllers\Install\ModulesController::class, 'index']), __('lang_v1.modules'), ['icon' => 'fa fas fa-plug', 'active' => request()->segment(1) == 'manage-modules'])->order(60);
            }

            //Booking menu
            if (in_array('booking', $enabled_modules) && (auth()->user()->can('crud_all_bookings') || auth()->user()->can('crud_own_bookings'))) {
                $menu->url(action([\App\Http\Controllers\Restaurant\BookingController::class, 'index']), __('restaurant.bookings'), ['icon' => 'fas fa fa-calendar-check', 'active' => request()->segment(1) == 'bookings'])->order(65);
            }

            //Kitchen menu
            if (in_array('kitchen', $enabled_modules)) {
                $menu->url(action([\App\Http\Controllers\Restaurant\KitchenController::class, 'index']), __('restaurant.kitchen'), ['icon' => 'fa fas fa-fire', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'kitchen'])->order(70);
            }

            //Service Staff menu
            if (in_array('service_staff', $enabled_modules)) {
                $menu->url(action([\App\Http\Controllers\Restaurant\OrderController::class, 'index']), __('restaurant.orders'), ['icon' => 'fa fas fa-list-alt', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'orders'])->order(75);
            }

            // //Notification template menu
            if (auth()->user()->can('send_notifications')) {
                $menu->url(action([\App\Http\Controllers\NotificationTemplateController::class, 'index']), __('lang_v1.notification_templates'), ['icon' => 'fa fas fa-envelope', 'active' => request()->segment(1) == 'notification-templates'])->order(80);
            }

            // Recruitment Dropdown
            if (auth()->user()->can('recruitment.dashboard') || auth()->user()->can('job_opening.view') || auth()->user()->can('candidate.view') || auth()->user()->can('interview.view')) {
                $menu->dropdown(
                    'Recruitment',
                    function ($sub) {
                        if (auth()->user()->can('recruitment.dashboard')) {
                            $sub->url(
                                route('admin.recruitment.dashboard'),
                                'Dashboard',
                                ['icon' => 'fa fas fa-tachometer-alt', 'active' => request()->segment(2) == 'recruitment' && request()->segment(3) == 'dashboard']
                            );
                            $sub->url(
                                route('admin.recruitment.summary'),
                                'Summary',
                                ['icon' => 'fa fas fa-bar-chart', 'active' => request()->segment(2) == 'recruitment' && request()->segment(3) == 'summary']
                            );
                        }
                        if (auth()->user()->can('job_opening.view')) {
                            $sub->url(
                                route('admin.job_openings.index'),
                                'Job Openings',
                                ['icon' => 'fa fas fa-briefcase', 'active' => request()->segment(3) == 'job_openings']
                            );
                        }
                        if (auth()->user()->can('candidate.view')) {
                            $sub->url(
                                route('admin.candidates.pipeline'),
                                'Hiring Pipeline',
                                ['icon' => 'fa fas fa-columns', 'active' => request()->segment(3) == 'pipeline']
                            );
                            $sub->url(
                                route('admin.candidates.index'),
                                'Candidates',
                                ['icon' => 'fa fas fa-users', 'active' => request()->segment(3) == 'candidates']
                            );
                        }
                        if (auth()->user()->can('interview.view')) {
                            $sub->url(
                                route('admin.interviews.index'),
                                'Interviews',
                                ['icon' => 'fa fas fa-calendar-alt', 'active' => request()->segment(3) == 'interviews']
                            );
                        }
                    },
                    ['icon' => 'fa fas fa-user-tie']
                )->order(82);
            }

            // Settings Dropdown
            if (auth()->user()->can('business_settings.access') ||
                auth()->user()->can('barcode_settings.access') ||
                auth()->user()->can('invoice_settings.access') ||
                auth()->user()->can('tax_rate.view') ||
                auth()->user()->can('tax_rate.create') ||
                auth()->user()->can('access_package_subscriptions')) {
                $menu->dropdown(
                    __('business.settings'),
                    function ($sub) use ($enabled_modules) {
                        if (auth()->user()->can('business_settings.access')) {
                            $sub->url(
                                action([\App\Http\Controllers\BusinessController::class, 'getBusinessSettings']),
                                __('business.business_settings'),
                                ['icon' => 'fa fas fa-cogs', 'active' => request()->segment(1) == 'business', 'id' => 'tour_step2']
                            );
                            $sub->url(
                                action([\App\Http\Controllers\BusinessLocationController::class, 'index']),
                                __('business.business_locations'),
                                ['icon' => 'fa fas fa-map-marker', 'active' => request()->segment(1) == 'business-location']
                            );
                        }
                         if (auth()->user()->can('invoice_settings.access')) {
                             $sub->url(
                                 action([\App\Http\Controllers\InvoiceSchemeController::class, 'index']),
                                 __('invoice.invoice_settings'),
                                 ['icon' => 'fa fas fa-file', 'active' => in_array(request()->segment(1), ['invoice-schemes', 'invoice-layouts'])]
                             );
                         }
                         if (auth()->user()->can('barcode_settings.access')) {
                             $sub->url(
                                 action([\App\Http\Controllers\BarcodeController::class, 'index']),
                                 __('barcode.barcode_settings'),
                                 ['icon' => 'fa fas fa-barcode', 'active' => request()->segment(1) == 'barcodes']
                             );
                         }
                         if (auth()->user()->can('access_printers')) {
                             $sub->url(
                                 action([\App\Http\Controllers\PrinterController::class, 'index']),
                                 __('printer.receipt_printers'),
                                 ['icon' => 'fa fas fa-share-alt', 'active' => request()->segment(1) == 'printers']
                             );
                         }

                         if (auth()->user()->can('tax_rate.view') || auth()->user()->can('tax_rate.create')) {
                             $sub->url(
                                 action([\App\Http\Controllers\TaxRateController::class, 'index']),
                                 __('tax_rate.tax_rates'),
                                 ['icon' => 'fa fas fa-bolt', 'active' => request()->segment(1) == 'tax-rates']
                             );
                         }

                         if (in_array('tables', $enabled_modules) && auth()->user()->can('access_tables')) {
                             $sub->url(
                                 action([\App\Http\Controllers\Restaurant\TableController::class, 'index']),
                                 __('restaurant.tables'),
                                 ['icon' => 'fa fas fa-table', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'tables']
                             );
                         }

                         if (in_array('modifiers', $enabled_modules) && (auth()->user()->can('product.view') || auth()->user()->can('product.create'))) {
                             $sub->url(
                                 action([\App\Http\Controllers\Restaurant\ModifierSetsController::class, 'index']),
                                 __('restaurant.modifiers'),
                                 ['icon' => 'fa fas fa-pizza-slice', 'active' => request()->segment(1) == 'modules' && request()->segment(2) == 'modifiers']
                             );
                         }

                         if (in_array('types_of_service', $enabled_modules) && auth()->user()->can('access_types_of_service')) {
                             $sub->url(
                                 action([\App\Http\Controllers\TypesOfServiceController::class, 'index']),
                                 __('lang_v1.types_of_service'),
                                 ['icon' => 'fa fas fa-user-circle', 'active' => request()->segment(1) == 'types-of-service']
                             );
                         }
                    },
                    ['icon' => 'fa fas fa-cog', 'id' => 'tour_step3']
                )->order(85);
            }
        });

        //Add menus from modules
        $moduleUtil = new ModuleUtil;
        $moduleUtil->getModuleData('modifyAdminMenu');

        return $next($request);
    }
}
