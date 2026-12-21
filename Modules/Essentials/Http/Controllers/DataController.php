<?php

namespace Modules\Essentials\Http\Controllers;

use App\BusinessLocation;
use App\Category;
use App\User;
use App\Utils\ModuleUtil;
use App\Utils\TransactionUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Menu;
use Modules\Essentials\Entities\DocumentShare;
use Modules\Essentials\Entities\EssentialsAllowanceAndDeduction;
use Modules\Essentials\Entities\EssentialsDesignationDocument;
use Modules\Essentials\Entities\EssentialsHoliday;
use Modules\Essentials\Entities\EssentialsLeave;
use Modules\Essentials\Entities\EssentialsTodoComment;
use Modules\Essentials\Entities\EssentialsUserAllowancesAndDeduction;
use Modules\Essentials\Entities\Reminder;
use Modules\Essentials\Entities\ToDo;

class DataController extends Controller
{
    /**
     * Parses notification message from database.
     *
     * @return array
     */
    public function parse_notification($notification)
    {
        $notification_data = [];
        if ($notification->type ==
            'Modules\Essentials\Notifications\DocumentShareNotification') {
            $notifiction_data = DocumentShare::documentShareNotificationData($notification->data);
            $notification_data = [
                'msg' => $notifiction_data['msg'],
                'icon_class' => $notifiction_data['icon'],
                'link' => $notifiction_data['link'],
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at->diffForHumans(),
            ];
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\NewMessageNotification') {
            $data = $notification->data;
            $msg = __('essentials::lang.new_message_notification', ['sender' => $data['from']]);

            $notification_data = [
                'msg' => $msg,
                'icon_class' => 'fas fa-envelope bg-green',
                'link' => route('chat.index'),
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at->diffForHumans(),
            ];
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\NewLeaveNotification') {
            $data = $notification->data;

            $employee = User::find($data['applied_by']);

            if (! empty($employee)) {
                $msg = __('essentials::lang.new_leave_notification', ['employee' => $employee->user_full_name, 'ref_no' => $data['ref_no']]);

                $notification_data = [
                    'msg' => $msg,
                    'icon_class' => 'fas fa-user-times bg-green',
                    'link' => action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            }
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\LeaveStatusNotification') {
            $data = $notification->data;

            $admin = User::find($data['changed_by']);

            if (! empty($admin)) {
                $msg = __('essentials::lang.status_change_notification', ['status' => $data['status'], 'ref_no' => $data['ref_no'], 'admin' => $admin->user_full_name]);

                $notification_data = [
                    'msg' => $msg,
                    'icon_class' => 'fas fa-user-times bg-green',
                    'link' => action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            }
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\PayrollNotification') {
            $data = $notification->data;

            $month = \Carbon::createFromFormat('m', $data['month'])->format('F');

            $msg = '';

            $created_by = User::find($data['created_by']);

            if (! empty($created_by)) {
                if ($data['action'] == 'created') {
                    $msg = __('essentials::lang.payroll_added_notification', ['month_year' => $month.'/'.$data['year'], 'ref_no' => $data['ref_no'], 'created_by' => $created_by->user_full_name]);
                } elseif ($data['action'] == 'updated') {
                    $msg = __('essentials::lang.payroll_updated_notification', ['month_year' => $month.'/'.$data['year'], 'ref_no' => $data['ref_no'], 'created_by' => $created_by->user_full_name]);
                }

                $notification_data = [
                    'msg' => $msg,
                    'icon_class' => 'fas fa-money-bill-alt bg-green',
                    'link' => action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index']),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            }
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\NewTaskNotification') {
            $data = $notification->data;

            $assigned_by = User::find($data['assigned_by']);

            if (! empty($assigned_by)) {
                $msg = __('essentials::lang.new_task_notification', ['assigned_by' => $assigned_by->user_full_name, 'task_id' => $data['task_id']]);

                $notification_data = [
                    'msg' => $msg,
                    'icon_class' => 'ion ion-clipboard bg-green',
                    'link' => action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], $data['id']),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            }
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\NewTaskCommentNotification') {
            $data = $notification->data;

            $comment = EssentialsTodoComment::with(['task', 'added_by'])->find($data['comment_id']);
            if (! empty($comment) && $comment->task) {
                $msg = __('essentials::lang.new_task_comment_notification', ['added_by' => $comment->added_by->user_full_name, 'task_id' => $comment->task->task_id]);

                $notification_data = [
                    'msg' => $msg,
                    'icon_class' => 'fas fa-envelope bg-green',
                    'link' => action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], $comment->task->id),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            }
        } elseif ($notification->type ==
            'Modules\Essentials\Notifications\NewTaskDocumentNotification') {
            $data = $notification->data;

            $uploaded_by = User::find($data['uploaded_by']);

            if (! empty($uploaded_by)) {
                $msg = __('essentials::lang.new_task_document_notification', ['uploaded_by' => $uploaded_by->user_full_name, 'task_id' => $data['task_id']]);

                $notification_data = [
                    'msg' => $msg,
                    'icon_class' => 'fas fa-file bg-green',
                    'link' => action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], $data['id']),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at->diffForHumans(),
                ];
            }
        }

        return $notification_data;
    }

    /**
     * Defines user permissions for the module.
     *
     * @return array
     */
    public function user_permissions()
    {
        return [
            [
                'value' => 'essentials.crud_leave_type',
                'label' => __('essentials::lang.crud_leave_type'),
                'default' => false,
            ],
            [
                'value' => 'essentials.crud_all_leave',
                'label' => __('essentials::lang.crud_all_leave'),
                'default' => false,
                'is_radio' => true,
                'radio_input_name' => 'leave_crud',
            ],
            [
                'value' => 'essentials.crud_own_leave',
                'label' => __('essentials::lang.crud_own_leave'),
                'default' => false,
                'is_radio' => true,
                'radio_input_name' => 'leave_crud',
            ],
            [
                'value' => 'essentials.approve_leave',
                'label' => __('essentials::lang.approve_leave'),
                'default' => false,
            ],
            [
                'value' => 'essentials.crud_all_attendance',
                'label' => __('essentials::lang.crud_all_attendance'),
                'default' => false,
                'is_radio' => true,
                'radio_input_name' => 'attendance_crud',
            ],
            [
                'value' => 'essentials.view_own_attendance',
                'label' => __('essentials::lang.view_own_attendance'),
                'default' => false,
                'is_radio' => true,
                'radio_input_name' => 'attendance_crud',
            ],
            [
                'value' => 'essentials.allow_users_for_attendance_from_web',
                'label' => __('essentials::lang.allow_users_for_attendance_from_web'),
                'default' => false,
            ],
            [
                'value' => 'essentials.allow_users_for_attendance_from_api',
                'label' => __('essentials::lang.allow_users_for_attendance_from_api'),
                'default' => false,
            ],
            [
                'value' => 'essentials.view_allowance_and_deduction',
                'label' => __('essentials::lang.view_pay_component'),
                'default' => false,
            ],
            [
                'value' => 'essentials.add_allowance_and_deduction',
                'label' => __('essentials::lang.add_pay_component'),
                'default' => false,
            ],
            [
                'value' => 'essentials.crud_department',
                'label' => __('essentials::lang.crud_department'),
                'default' => false,
            ],
            [
                'value' => 'essentials.crud_designation',
                'label' => __('essentials::lang.crud_designation'),
                'default' => false,
            ],

            [
                'value' => 'essentials.view_all_payroll',
                'label' => __('essentials::lang.view_all_payroll'),
                'default' => false,
            ],
            [
                'value' => 'essentials.create_payroll',
                'label' => __('essentials::lang.add_payroll'),
                'default' => false,
            ],
            [
                'value' => 'essentials.update_payroll',
                'label' => __('essentials::lang.edit_payroll'),
                'default' => false,
            ],
            [
                'value' => 'essentials.delete_payroll',
                'label' => __('essentials::lang.delete_payroll'),
                'default' => false,
            ],
            [
                'value' => 'essentials.assign_todos',
                'label' => __('essentials::lang.assign_todos'),
                'default' => false,
            ],
            [
                'value' => 'essentials.add_todos',
                'label' => __('essentials::lang.add_todos'),
                'default' => false,
            ],
            [
                'value' => 'essentials.edit_todos',
                'label' => __('essentials::lang.edit_todos'),
                'default' => false,
            ],
            [
                'value' => 'essentials.delete_todos',
                'label' => __('essentials::lang.delete_todos'),
                'default' => false,
            ],
            [
                'value' => 'essentials.create_message',
                'label' => __('essentials::lang.create_message'),
                'default' => false,
            ],
            [
                'value' => 'essentials.view_message',
                'label' => __('essentials::lang.view_message'),
                'default' => false,
            ],
            [
                'value' => 'essentials.access_sales_target',
                'label' => __('essentials::lang.access_sales_target'),
                'default' => false,
            ],
            [
                'value' => 'essentials.manage_company_policies',
                'label' => __('essentials::lang.manage_company_policies'),
                'default' => false,
            ],
        ];
    }

    /**
     * Superadmin package permissions
     *
     * @return array
     */
    public function superadmin_package()
    {
        return [
            [
                'name' => 'essentials_module',
                'label' => __('essentials::lang.essentials_module'),
                'default' => false,
            ],
        ];
    }

    /**
     * Adds Essentials menus
     *
     * @return null
     */
    public function modifyAdminMenu()
    {
        $module_util = new ModuleUtil();

        $business_id = session()->get('user.business_id');
        $is_essentials_enabled = (bool) $module_util->hasThePermissionInSubscription($business_id, 'essentials_module');

        if ($is_essentials_enabled) {
            Menu::modify('admin-sidebar-menu', function ($menu) use ($module_util, $business_id) {
                if (empty($menu)) {
                    return;
                }
                $is_admin = $module_util->is_admin(auth()->user(), $business_id);
                $can_view_hr_dashboard = auth()->user()->can('superadmin') || $is_admin || auth()->user()->can('essentials.view_hr_dashboard');

                if ($can_view_hr_dashboard) {
                    $menu->url(
                            action([\Modules\Essentials\Http\Controllers\DashboardController::class, 'hrAdminDashboard']),
                            'HR & Admin Dashboard',
                            ['icon' => 'fa fas fa-chart-pie', 'active' => request()->segment(2) == 'hr-admin-dashboard', 'style' => config('app.env') == 'demo' ? 'background-color: #2563eb !important;' : '']
                        )
                    ->order(86);
                }

                $menu->url(
                        action([\Modules\Essentials\Http\Controllers\DashboardController::class, 'hrmDashboard']),
                        __('essentials::lang.hrm'),
                        ['icon' => 'fa fas fa-users', 'active' => request()->segment(1) == 'hrm' && request()->segment(2) != 'hr-admin-dashboard', 'style' => config('app.env') == 'demo' ? 'background-color: #605ca8 !important;' : '']
                    )
                ->order(87);

                if (auth()->user()->can('essentials.view_message') || auth()->user()->can('essentials.create_message')) {
                    $menu->url(
                        route('chat.index'),
                        __('essentials::lang.messages'),
                        ['icon' => 'fa fas fa-comments', 'active' => request()->segment(1) == 'chat']
                    )->order(88);
                }

                // Temporarily hidden from the sidebar per user request; restore by uncommenting.
                // $menu->url(
                //     action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'index']),
                //     __('essentials::lang.essentials'),
                //     ['icon' => 'fa fas fa-check-circle', 'active' => request()->segment(1) == 'essentials', 'style' => config('app.env') == 'demo' ? 'background-color: #001f3f !important;' : '']
                // )
                // ->order(87);
            });
        }
    }

    /**
     * Function to add essential module taxonomies
     *
     * @return array
     */
    public function addTaxonomies()
    {
        return [
            'hrm_department' => [
                'taxonomy_label' => __('essentials::lang.department'),
                'heading' => __('essentials::lang.departments'),
                'sub_heading' => __('essentials::lang.manage_departments'),
                'enable_taxonomy_code' => true,
                'taxonomy_code_label' => __('essentials::lang.department_id'),
                'taxonomy_code_help_text' => __('essentials::lang.department_code_help'),
                'enable_sub_taxonomy' => false,
                'navbar' => 'essentials::layouts.nav_hrm',
            ],

            'hrm_designation' => [
                'taxonomy_label' => __('essentials::lang.designation'),
                'heading' => __('essentials::lang.designations'),
                'sub_heading' => __('essentials::lang.manage_designations'),
                'enable_taxonomy_code' => false,
                'taxonomy_code_help_text' => __('essentials::lang.designation_code_help'),
                'enable_sub_taxonomy' => false,
                'navbar' => 'essentials::layouts.nav_hrm',
            ],
        ];
    }

    /**
     * Function to generate view parts
     *
     * @param  array  $data
     */
    public function moduleViewPartials($data)
    {
        if ($data['view'] == 'manage_user.create' || $data['view'] == 'manage_user.edit') {
            $business_id = session()->get('business.id');
            $departments = Category::forDropdown($business_id, 'hrm_department');
            $designations = Category::forDropdown($business_id, 'hrm_designation');
            $pay_comoponenets = EssentialsAllowanceAndDeduction::forDropdown($business_id);

            $user = ! empty($data['user']) ? $data['user'] : null;

            $allowance_deduction_ids = [];
            if (! empty($user)) {
                $allowance_deduction_ids = EssentialsUserAllowancesAndDeduction::where('user_id', $user->id)
                                            ->pluck('allowance_deduction_id')
                                            ->toArray();
            }

            $locations = BusinessLocation::forDropdown($business_id, false, false, true, false);

            return view('essentials::partials.user_form_part', compact('departments', 'designations', 'user', 'pay_comoponenets', 'allowance_deduction_ids', 'locations'))
                ->render();
        } elseif ($data['view'] == 'manage_user.show') {
            $user = ! empty($data['user']) ? $data['user'] : null;
            $user_department = Category::find($user->essentials_department_id);
            $user_designstion = Category::find($user->essentials_designation_id);
            $designation_doc = ! empty($user->essentials_designation_id)
                ? EssentialsDesignationDocument::where('business_id', $user->business_id)
                    ->where('designation_id', $user->essentials_designation_id)
                    ->first()
                : null;
            $work_location = BusinessLocation::find($user->location_id);
            $selected_pay_components = EssentialsAllowanceAndDeduction::join(
                'essentials_user_allowance_and_deductions as euad',
                'euad.allowance_deduction_id',
                '=',
                'essentials_allowances_and_deductions.id'
            )
                ->where('euad.user_id', $user->id)
                ->select(
                    'essentials_allowances_and_deductions.id',
                    'essentials_allowances_and_deductions.description',
                    'essentials_allowances_and_deductions.type',
                    'essentials_allowances_and_deductions.amount',
                    'essentials_allowances_and_deductions.amount_type'
                )
                ->get();

            return view('essentials::partials.user_details_part', compact('user_department', 'user_designstion', 'designation_doc', 'user', 'work_location', 'selected_pay_components'))
                ->render();
        }
    }

    /**
     * Function to process model after being saved
     *
     * @param  array  $data['event' => 'Event name', 'model_instance' => 'Model instance']
     */
    public function afterModelSaved($data)
    {
        if ($data['event'] == 'user_saved') {
            $user = $data['model_instance'];
            $user->essentials_department_id = request()->input('essentials_department_id');
            $user->essentials_designation_id = request()->input('essentials_designation_id');
            $user->essentials_salary = request()->input('essentials_salary');
            $user->essentials_pay_period = request()->input('essentials_pay_period');
            $user->essentials_pay_cycle = request()->input('essentials_pay_cycle');
            $user->location_id = request()->input('location_id');

            if (request()->has('joining_date')) {
                $joining_date = request()->input('joining_date');
                $user->joining_date = ! empty($joining_date) ? app(ModuleUtil::class)->uf_date($joining_date) : null;
            }
            if (request()->has('leaving_date')) {
                $leaving_date = request()->input('leaving_date');
                $user->leaving_date = ! empty($leaving_date) ? app(ModuleUtil::class)->uf_date($leaving_date) : null;
            }
            foreach (['esic', 'pf', 'insurance', 'loan', 'other'] as $component_key) {
                $type_input = request()->input('essentials_'.$component_key.'_type');
                $value_input = request()->input('essentials_'.$component_key.'_value');
                $user->{'essentials_'.$component_key.'_type'} = in_array($type_input, ['fixed', 'percent']) ? $type_input : 'fixed';
                $user->{'essentials_'.$component_key.'_value'} = is_numeric($value_input) ? (float) $value_input : 0;
            }

            foreach (['kpi_file', 'kra_file', 'sop_file'] as $file_field) {
                if (request()->hasFile($file_field)) {
                    $upload_dir = public_path('uploads/user_hrm_docs');
                    if (! file_exists($upload_dir)) {
                        @mkdir($upload_dir, 0777, true);
                    }

                    $old_file = $user->{$file_field} ?? null;
                    if (! empty($old_file)) {
                        $old_path = $upload_dir.DIRECTORY_SEPARATOR.$old_file;
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }

                    $file = request()->file($file_field);
                    $filename = $file_field.'_'.time().'_'.$user->id.'.'.$file->getClientOriginalExtension();
                    $file->move($upload_dir, $filename);
                    $user->{$file_field} = $filename;
                }
            }
            $user->save();

            $non_deleteable_pc_ids = $this->getNonDeletablePayComponents($user->business_id, $user->id);

            //delete  existing pay component
            EssentialsUserAllowancesAndDeduction::where('user_id', $user->id)
                    ->whereNotIn('allowance_deduction_id', $non_deleteable_pc_ids)
                    ->delete();

            //if pay component exist add to db
            if (! empty(request()->input('pay_components'))) {
                $pay_components = request()->input('pay_components');
                foreach ($pay_components as $key => $pay_component) {
                    EssentialsUserAllowancesAndDeduction::insert(['user_id' => $user->id, 'allowance_deduction_id' => $pay_component]);
                }
            }
        }
    }

    public function profitLossReportData($data)
    {
        $business_id = $data['business_id'];
        $location_id = ! empty($data['location_id']) ? $data['location_id'] : null;
        $start_date = ! empty($data['start_date']) ? $data['start_date'] : null;
        $end_date = ! empty($data['end_date']) ? $data['end_date'] : null;
        $user_id = ! empty($data['user_id']) ? $data['user_id'] : null;

        $total_payroll = $this->__getTotalPayroll(
            $business_id,
            $start_date,
            $end_date,
            $location_id,
            $user_id
        );

        $report_data = [
            //left side data
            [
                [
                    'value' => $total_payroll,
                    'label' => __('essentials::lang.total_payroll'),
                    'add_to_net_profit' => true,
                ],
            ],

            //right side data
            [],
        ];

        return $report_data;
    }

    /**
     * Calculates total payroll
     *
     * @param  int  $business_id
     * @param  string  $start_date = null
     * @param  string  $end_date = null
     * @param  int  $location_id = null
     * @return array
     */
    private function __getTotalPayroll(
        $business_id,
        $start_date = null,
        $end_date = null,
        $location_id = null,
        $user_id = null
        ) {
        $transactionUtil = new TransactionUtil();

        $transaction_totals = $transactionUtil->getTransactionTotals(
            $business_id,
            ['payroll'],
            $start_date,
            $end_date,
            $location_id,
            $user_id
            );

        return $transaction_totals['total_payroll'];
    }

    protected function isDepartmentTeamLead($user): bool
    {
        if (empty($user) || empty($user->essentials_department_id) || empty($user->essentials_designation_id)) {
            return false;
        }

        $designation_name = Category::where('id', $user->essentials_designation_id)->value('name');
        if (empty($designation_name)) {
            return false;
        }

        return (bool) preg_match('/\b(tl|lead|manager|head|director|founder|supervisor)\b/i', $designation_name);
    }

    protected function getTeamDesignationIds($business_id, $department_id): array
    {
        return User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->where('essentials_department_id', $department_id)
            ->whereNotNull('essentials_designation_id')
            ->distinct()
            ->pluck('essentials_designation_id')
            ->toArray();
    }

    public function userHrmDocuments(Request $request)
    {
        $business_id = session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all_docs = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all_docs && $this->isDepartmentTeamLead($current_user);
        $can_manage_docs = $can_manage_all_docs || $is_team_lead;

        $users_query = User::where('business_id', $business_id)
                        ->user()
                        ->active()
                        ->notLeft()
                        ->select('id', 'surname', 'first_name', 'last_name', 'essentials_designation_id', 'essentials_department_id', 'kpi_file', 'kra_file', 'sop_file', 'location_id');

        if ($can_manage_all_docs || $current_user->can('user.view')) {
            $permitted_locations = $current_user->permitted_locations();
            if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
                $users_query->whereIn('location_id', $permitted_locations);
            }
        } elseif ($is_team_lead) {
            $users_query->where('essentials_department_id', $current_user->essentials_department_id);
        } else {
            $users_query->where('id', $current_user->id);
        }

        $users = $users_query->get();

        $designations_query = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->orderBy('name');

        if (! $can_manage_all_docs && $is_team_lead) {
            $team_desig_ids = $this->getTeamDesignationIds($business_id, $current_user->essentials_department_id);
            $designations_query->whereIn('id', ! empty($team_desig_ids) ? $team_desig_ids : [0]);
        }

        $designations = $designations_query->get()->keyBy('id');

        $designation_docs = EssentialsDesignationDocument::where('business_id', $business_id)
            ->get()
            ->keyBy('designation_id');

        return view('essentials::hrm.user_documents', compact('users', 'designations', 'designation_docs', 'can_manage_docs'));
    }

    /**
     * Save or update KPI / KRA / SOP PDFs assigned to a designation.
     */
    public function saveDesignationHrmDocuments(Request $request)
    {
        $current_user = auth()->user();
        $business_id = session()->get('business.id');

        $can_manage_all_docs = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all_docs && $this->isDepartmentTeamLead($current_user);

        if (! $can_manage_all_docs && ! $is_team_lead) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'designation_id' => 'required|integer',
            'kpi_file' => 'nullable|file|mimes:pdf|max:20480',
            'kra_file' => 'nullable|file|mimes:pdf|max:20480',
            'sop_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $designation = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->findOrFail($request->input('designation_id'));

        if ($is_team_lead) {
            $team_desig_ids = $this->getTeamDesignationIds($business_id, $current_user->essentials_department_id);
            if (! in_array((int) $designation->id, array_map('intval', $team_desig_ids), true)) {
                abort(403, 'You can only update documents for designations in your own department.');
            }
        }

        $doc = EssentialsDesignationDocument::firstOrNew([
            'business_id' => $business_id,
            'designation_id' => $designation->id,
        ]);

        $this->storeUploadedHrmDocs($request, $doc, 'desig_'.$designation->id);
        $doc->save();

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => __('lang_v1.updated_success'),
        ]);
    }

    /**
     * Save or update KPI / KRA / SOP PDFs for a specific employee.
     */
    public function saveUserHrmDocuments(Request $request)
    {
        $current_user = auth()->user();
        $business_id = session()->get('business.id');

        $can_manage_all_docs = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all_docs && $this->isDepartmentTeamLead($current_user);

        if (! $can_manage_all_docs && ! $is_team_lead) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'user_id' => 'required|integer',
            'kpi_file' => 'nullable|file|mimes:pdf|max:20480',
            'kra_file' => 'nullable|file|mimes:pdf|max:20480',
            'sop_file' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $target_user = User::where('business_id', $business_id)->findOrFail($request->input('user_id'));

        if ($is_team_lead && (int) $target_user->essentials_department_id !== (int) $current_user->essentials_department_id) {
            abort(403, 'You can only update documents for employees in your own department.');
        }

        $this->storeUploadedHrmDocs($request, $target_user, 'user_'.$target_user->id);
        $target_user->save();

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => __('lang_v1.updated_success'),
        ]);
    }

    protected function storeUploadedHrmDocs(Request $request, $model, string $prefix): void
    {
        $upload_dir = public_path('uploads/user_hrm_docs');
        if (! file_exists($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        foreach (['kpi_file', 'kra_file', 'sop_file'] as $file_field) {
            if ($request->hasFile($file_field)) {
                $old_file = $model->{$file_field} ?? null;
                if (! empty($old_file)) {
                    $old_path = $upload_dir.DIRECTORY_SEPARATOR.$old_file;
                    if (file_exists($old_path)) {
                        @unlink($old_path);
                    }
                }

                $file = $request->file($file_field);
                $filename = $prefix.'_'.$file_field.'_'.time().'.'.$file->getClientOriginalExtension();
                $file->move($upload_dir, $filename);
                $model->{$file_field} = $filename;
            }
        }
    }

    /**
     * Fetches all calender events for the module
     *
     * @param  array  $data
     * @return array
     */
    public function calendarEvents($data)
    {
        $events = [];
        if (in_array('todo', $data['events'])) {
            $projectTasks = \App\ProjectTask::whereHas('project', function ($pq) use ($data) {
                $pq->where('business_id', $data['business_id']);
            })
                ->where(function ($query) use ($data) {
                    $query->where('user_id', $data['user_id'])
                        ->orWhereHas('users', function ($q) use ($data) {
                            $q->where('users.id', $data['user_id']);
                        });
                })
                ->whereBetween(DB::raw('date(start_date)'), [$data['start_date'], $data['end_date']])
                ->get();

            foreach ($projectTasks as $pt) {
                $events[] = [
                    'title' => $pt->task_name,
                    'start' => $pt->start_date,
                    'end' => $pt->end_date,
                    'url' => route('project-tasks.view', [$pt->id]),
                    'backgroundColor' => '#33006F',
                    'borderColor' => '#33006F',
                    'event_type' => 'todo',
                    'allDay' => false,
                ];
            }
        }

        if (in_array('holiday', $data['events'])) {
            $holidays_query = EssentialsHoliday::where('business_id', $data['business_id']);

            if (! empty($data['user_id'])) {
                $user = User::where('business_id', $data['business_id'])->find($data['user_id']);
                $permitted_locations = $user->permitted_locations();
                if ($permitted_locations != 'all') {
                    $holidays_query->where(function ($query) use ($permitted_locations) {
                        $query->whereIn('location_id', $permitted_locations)
                            ->orWhereNull('location_id');
                    });
                }
            }

            if (! empty($data['location_id'])) {
                $holidays_query->where('location_id', $data['location_id']);
            }

            $holidays = $holidays_query->whereDate('start_date', '>=',
                            $data['start_date'])
                            ->whereDate('start_date', '<=', $data['end_date'])
                            ->get();

            foreach ($holidays as $holiday) {
                $events[] = [
                    'title' => $holiday->name,
                    'start' => $holiday->start_date,
                    'end' => $holiday->end_date,
                    'url' => action([\Modules\Essentials\Http\Controllers\EssentialsHolidayController::class, 'index']),
                    'backgroundColor' => '#568203',
                    'borderColor' => '#568203',
                    'allDay' => true,
                    'event_type' => 'holiday',
                ];
            }
        }

        if (in_array('leaves', $data['events'])) {
            $leaves_query = EssentialsLeave::where('essentials_leaves.business_id', $data['business_id'])
                        ->join('users as u', 'u.id', '=', 'essentials_leaves.user_id')
                        ->join('essentials_leave_types as lt', 'lt.id', '=', 'essentials_leaves.essentials_leave_type_id')
                        ->select([
                            'essentials_leaves.id',
                            DB::raw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as user"),
                            'lt.leave_type',
                            'start_date',
                            'end_date',
                        ]);

            if (! empty($data['user_id'])) {
                $leaves_query->where('essentials_leaves.user_id', $data['user_id']);
            }

            $leaves = $leaves_query->whereDate('essentials_leaves.start_date', '>=', $data['start_date'])
                            ->whereDate('essentials_leaves.start_date', '<=', $data['end_date'])
                            ->get();
            foreach ($leaves as $leave) {
                $events[] = [
                    'title' => $leave->user,
                    'title_html' => $leave->user.'<br>'.$leave->leave_type,
                    'start' => $leave->start_date,
                    'end' => $leave->end_date,
                    'url' => action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']),
                    'backgroundColor' => '#BA0021',
                    'borderColor' => '#BA0021',
                    'allDay' => true,
                    'event_type' => 'leaves',
                ];
            }
        }

        if (in_array('reminder', $data['events'])) {
            $reminder_events = Reminder::getReminders($data);
            $events = array_merge($events, $reminder_events);
        }

        return $events;
    }

    /**
     * List of calendar event types
     *
     * @return array
     */
    public function eventTypes()
    {
        return [
            'todo' => [
                'label' => __('essentials::lang.todo'),
                'color' => '#33006F',
            ],
            'holiday' => [
                'label' => __('essentials::lang.holidays'),
                'color' => '#568203',
            ],
            'leaves' => [
                'label' => __('essentials::lang.leaves'),
                'color' => '#BA0021',
            ],
            'reminder' => [
                'label' => __('essentials::lang.reminders'),
                'color' => '#ff851b',
            ],
        ];
    }

    /**
     * Returns addtional js, css, html and files which
     * will be included in the app layout
     *
     * @return array
     */
    public function get_additional_script()
    {
        $additional_js = '';
        $additional_css = '';
        $additional_html =
        '<div class="modal fade" id="task_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
        </div>';
        $additional_views = ['essentials::todo.todo_javascript'];

        return [
            'additional_js' => $additional_js,
            'additional_css' => $additional_css,
            'additional_html' => $additional_html,
            'additional_views' => $additional_views,
        ];
    }

    /**
     * Returns pay components who has applicable date
     * and assigned to given user
     *
     * @return array
     */
    public function getNonDeletablePayComponents($business_id, $user_id)
    {
        $ads = EssentialsAllowanceAndDeduction::join('essentials_user_allowance_and_deductions as euad', 'euad.allowance_deduction_id', '=', 'essentials_allowances_and_deductions.id')
                ->whereNotNull('essentials_allowances_and_deductions.applicable_date')
                ->where('business_id', $business_id)
                ->where('euad.user_id', $user_id)
                ->get();

        $ids = $ads->pluck('id')->toArray();

        return $ids;
    }

    /**
     * Returns todo dropdown
     *
     * @param $business_id
     * @return array
     */
    public function getTodosDropdown($business_id)
    {
        $todos = ToDo::where('business_id', $business_id)
                    ->select(DB::raw("CONCAT(task, ' (', task_id , ')') AS task_name"), 'id')
                    ->pluck('task_name', 'id')
                    ->toArray();

        return $todos;
    }

    /**
     * Returns task for user
     *
     * @param $user_id
     * @return array
     */
    public function getAssignedTaskForUser($user_id)
    {
        $task_ids = DB::table('essentials_todos_users')
                    ->where('user_id', $user_id)
                    ->pluck('todo_id')
                    ->toArray();

        return $task_ids;
    }

    public function viewUserHrmDoc($user_id, $doc_type)
    {
        return $this->serveUserHrmDoc($user_id, $doc_type, false);
    }

    public function downloadUserHrmDoc($user_id, $doc_type)
    {
        return $this->serveUserHrmDoc($user_id, $doc_type, true);
    }

    public function viewDesignationHrmDoc($designation_id, $doc_type)
    {
        return $this->serveDesignationHrmDoc($designation_id, $doc_type, false);
    }

    public function downloadDesignationHrmDoc($designation_id, $doc_type)
    {
        return $this->serveDesignationHrmDoc($designation_id, $doc_type, true);
    }

    protected function serveDesignationHrmDoc($designation_id, $doc_type, $download = false)
    {
        $allowed_types = ['kpi_file', 'kra_file', 'sop_file'];
        if (! in_array($doc_type, $allowed_types, true)) {
            abort(404, 'Invalid document type');
        }

        $business_id = request()->session()->get('user.business_id');
        $doc = EssentialsDesignationDocument::where('business_id', $business_id)
            ->where('designation_id', $designation_id)
            ->firstOrFail();

        return $this->sendHrmDocResponse($doc->{$doc_type} ?? null, $download);
    }

    protected function serveUserHrmDoc($user_id, $doc_type, $download = false)
    {
        $allowed_types = ['kpi_file', 'kra_file', 'sop_file'];
        if (! in_array($doc_type, $allowed_types, true)) {
            abort(404, 'Invalid document type');
        }

        $business_id = request()->session()->get('user.business_id');
        $user = User::where('business_id', $business_id)->findOrFail($user_id);

        $current_user = auth()->user();
        $can_access = $current_user->can('user.view')
            || $current_user->can('user.update')
            || $current_user->can('user.create')
            || (int) $current_user->id === (int) $user->id
            || ($this->isDepartmentTeamLead($current_user) && (int) $user->essentials_department_id === (int) $current_user->essentials_department_id);

        if (! $can_access) {
            abort(403, 'Unauthorized action.');
        }

        $file_name = $user->{$doc_type} ?? null;

        if (empty($file_name) && ! empty($user->essentials_designation_id)) {
            $file_name = EssentialsDesignationDocument::where('business_id', $business_id)
                ->where('designation_id', $user->essentials_designation_id)
                ->value($doc_type);
        }

        return $this->sendHrmDocResponse($file_name, $download);
    }

    protected function sendHrmDocResponse($file_name, $download = false)
    {
        if (empty($file_name)) {
            abort(404, 'Document not found');
        }

        $candidates = [
            public_path('uploads/user_hrm_docs/'.$file_name),
            storage_path('app/user_hrm_docs/'.$file_name),
            storage_path('app/public/user_hrm_docs/'.$file_name),
            storage_path('app/public/uploads/user_hrm_docs/'.$file_name),
        ];

        $file_path = null;
        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                $file_path = $candidate;
                break;
            }
        }

        if (empty($file_path)) {
            abort(404, 'Document file not found');
        }

        $download_name = basename($file_name);
        if ($download) {
            return response()->download($file_path, $download_name);
        }

        return response()->file($file_path);
    }
}
