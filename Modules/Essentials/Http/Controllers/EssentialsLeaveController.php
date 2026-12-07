<?php

namespace Modules\Essentials\Http\Controllers;

use App\User;
use App\Utils\ModuleUtil;
use DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\EssentialsLeave;
use Modules\Essentials\Entities\EssentialsLeaveType;
use Modules\Essentials\Notifications\LeaveStatusNotification;
use Modules\Essentials\Notifications\NewLeaveNotification;
use Modules\Essentials\Utils\EssentialsMessageUtil;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Mail;

class EssentialsLeaveController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $moduleUtil;

    protected $leave_statuses;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->leave_statuses = [
            'pending' => [
                'name' => __('lang_v1.pending'),
                'class' => 'bg-yellow',
            ],
            'approved' => [
                'name' => __('essentials::lang.approved'),
                'class' => 'bg-green',
            ],
            'cancelled' => [
                'name' => __('essentials::lang.cancelled'),
                'class' => 'bg-red',
            ],
        ];
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }
        $can_crud_all_leave = auth()->user()->can('essentials.crud_all_leave');
        $can_crud_own_leave = auth()->user()->can('essentials.crud_own_leave');
        $is_subadmin = ((auth()->user()->roleId ?? 0) == 14);

        if (! $can_crud_all_leave && ! $can_crud_own_leave) {
            abort(403, 'Unauthorized action.');
        }
        if (request()->ajax()) {
            $leaves = EssentialsLeave::where('essentials_leaves.business_id', $business_id)
                        ->join('users as u', 'u.id', '=', 'essentials_leaves.user_id')
                        ->join('essentials_leave_types as lt', 'lt.id', '=', 'essentials_leaves.essentials_leave_type_id')
                        ->select([
                            'essentials_leaves.id',
                            DB::raw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as user"),
                            'lt.leave_type',
                            'start_date',
                            'end_date',
                            'ref_no',
                            'essentials_leaves.status',
                            'essentials_leaves.business_id',
                            'reason',
                            'status_note',
                        ]);

            if (! empty(request()->input('user_id'))) {
                $leaves->where('essentials_leaves.user_id', request()->input('user_id'));
            }

            if (! $can_crud_all_leave && $can_crud_own_leave && ! $is_subadmin) {
                $leaves->where('essentials_leaves.user_id', auth()->user()->id);
            }

            if ($is_subadmin) {
                $permitted_locations = auth()->user()->permitted_locations();
                if ($permitted_locations != 'all' && empty($permitted_locations) && !empty(auth()->user()->location_id)) {
                    $permitted_locations = [auth()->user()->location_id];
                }
                if ($permitted_locations != 'all') {
                    $permitted_locations = (array) $permitted_locations;
                    if (!empty($permitted_locations)) {
                        $leaves->whereIn('u.location_id', $permitted_locations);
                    } else {
                        $leaves->where('essentials_leaves.user_id', auth()->id());
                    }
                }
            }

            if (! empty(request()->input('status'))) {
                $leaves->where('essentials_leaves.status', request()->input('status'));
            }

            if (! empty(request()->input('leave_type'))) {
                $leaves->where('essentials_leaves.essentials_leave_type_id', request()->input('leave_type'));
            }

            if (! empty(request()->start_date) && ! empty(request()->end_date)) {
                $start = request()->start_date;
                $end = request()->end_date;
                $leaves->whereDate('essentials_leaves.start_date', '>=', $start)
                            ->whereDate('essentials_leaves.start_date', '<=', $end);
            }

            return Datatables::of($leaves)
                ->addColumn(
                    'action',
                    function ($row) {
                        $html = '<div style="display:flex;flex-wrap:wrap;gap:4px;">';
                        $can_approve = auth()->user()->can('essentials.approve_leave') || auth()->user()->can('essentials.crud_all_leave') || auth()->user()->can('superadmin');
                        if ($can_approve) {
                            if ($row->status === 'pending') {
                                $html .= '<button type="button" class="btn btn-xs btn-success change_status" data-status_note="'.e($row->status_note).'" data-leave-id="'.$row->id.'" data-orig-value="approved" title="Approve Leave"><i class="fa fa-check"></i> Approve</button>';
                                $html .= '<button type="button" class="btn btn-xs btn-warning change_status" data-status_note="'.e($row->status_note).'" data-leave-id="'.$row->id.'" data-orig-value="cancelled" title="Reject Leave"><i class="fa fa-times"></i> Reject</button>';
                            } else {
                                $html .= '<button type="button" class="btn btn-xs btn-default change_status" data-status_note="'.e($row->status_note).'" data-leave-id="'.$row->id.'" data-orig-value="'.e($row->status).'" title="Change Status"><i class="fa fa-exchange"></i> Status</button>';
                            }
                        }

                        $html .= '<button class="btn btn-xs btn-info btn-modal" data-container=".view_modal" data-href="'.action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'activity'], [$row->id]).'"><i class="fa fa-edit"></i> '.__('essentials::lang.activity').'</button>';

                        if (auth()->user()->can('essentials.crud_all_leave')) {
                            $html .= '<button class="btn btn-xs btn-danger delete-leave" data-href="'.action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'destroy'], [$row->id]).'"><i class="fa fa-trash"></i> '.__('messages.delete').'</button>';
                        }

                        $html .= '</div>';

                        return $html;
                    }
                )
                ->editColumn('start_date', function ($row) {
                    $start_date = \Carbon::parse($row->start_date);
                    $end_date = \Carbon::parse($row->end_date);

                    $diff = $start_date->diffInDays($end_date);
                    $diff += 1;
                    $start_date_formated = $this->moduleUtil->format_date($start_date);
                    $end_date_formated = $this->moduleUtil->format_date($end_date);

                    return $start_date_formated.' - '.$end_date_formated.' ('.$diff.\Str::plural(__('lang_v1.day'), $diff).')';
                })
                ->editColumn('status', function ($row) {
                    $status = '<span class="label '.$this->leave_statuses[$row->status]['class'].'">'
                    .$this->leave_statuses[$row->status]['name'].'</span>';

                    if (auth()->user()->can('essentials.crud_all_leave') || auth()->user()->can('essentials.approve_leave')) {
                        $status = '<a href="#" class="change_status" data-status_note="'.$row->status_note.'" data-leave-id="'.$row->id.'" data-orig-value="'.$row->status.'" data-status-name="'.$this->leave_statuses[$row->status]['name'].'"> '.$status.'</a>';
                    }

                    return $status;
                })
                ->filterColumn('user', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->removeColumn('id')
                ->rawColumns(['action', 'status'])
                ->make(true);
        }
        $users = [];
        if ($can_crud_all_leave || auth()->user()->can('essentials.approve_leave') || $is_subadmin) {
            if ($is_subadmin) {
                $permitted_locations = auth()->user()->permitted_locations();
                if ($permitted_locations != 'all' && empty($permitted_locations) && !empty(auth()->user()->location_id)) {
                    $permitted_locations = [auth()->user()->location_id];
                }
                $users_query = User::where('business_id', $business_id)->user()->active()->notLeft();
                if ($permitted_locations != 'all') {
                    $permitted_locations = (array) $permitted_locations;
                    if (!empty($permitted_locations)) {
                        $users_query->whereIn('location_id', $permitted_locations);
                    } else {
                        $users_query->where('id', auth()->id());
                    }
                }
                $users = $users_query
                    ->select('id', 'surname', 'first_name', 'last_name')
                    ->get()
                    ->mapWithKeys(function ($user) {
                        $full_name = trim(($user->surname ?? '').' '.($user->first_name ?? '').' '.($user->last_name ?? ''));
                        return [$user->id => $full_name];
                    })
                    ->filter(function ($name) {
                        return !empty(trim($name));
                    });
            } else {
                $users = User::forDropdown($business_id, false);
            }
        }
        $leave_statuses = $this->leave_statuses;

        $leave_types = collect(EssentialsLeaveType::forDropdown($business_id))
            ->filter(function ($name) {
                return stripos((string) $name, 'paid leave') === false;
            });
        
        // Get quick leave balance for current user
        $quick_balance_data = $this->buildUserLeaveBalanceData($business_id, auth()->user()->id);
        $quick_balance = $quick_balance_data['balance'];
        $probation_status = $quick_balance_data['probation'];
        $paid_summary = $quick_balance_data['paid_summary'];

        return view('essentials::leave.index')->with(compact('leave_statuses', 'users', 'leave_types', 'quick_balance', 'probation_status', 'paid_summary'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $business_id = request()->session()->get('user.business_id');

        $leave_types = collect(EssentialsLeaveType::forDropdown($business_id))
            ->filter(function ($name) {
                return stripos((string) $name, 'paid leave') === false;
            });

        $settings = request()->session()->get('business.essentials_settings');
        $settings = ! empty($settings) ? json_decode($settings, true) : [];

        $instructions = ! empty($settings['leave_instructions']) ? $settings['leave_instructions'] : '';

        $employees = [];
        if (auth()->user()->can('essentials.crud_all_leave')) {
            $employees = User::forDropdown($business_id, false, false, false, true);
        }

        return view('essentials::leave.create')->with(compact('leave_types', 'instructions', 'employees'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }
        $can_crud_all_leave = auth()->user()->can('essentials.crud_all_leave');
        $can_crud_own_leave = auth()->user()->can('essentials.crud_own_leave');

        if (! $can_crud_all_leave && ! $can_crud_own_leave) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['essentials_leave_type_id', 'start_date', 'end_date', 'reason']);

            $input['business_id'] = $business_id;
            $input['status'] = 'pending';
            $input['start_date'] = $this->moduleUtil->uf_date($input['start_date']);
            $input['end_date'] = $this->moduleUtil->uf_date($input['end_date']);

            DB::beginTransaction();
            if (auth()->user()->can('essentials.crud_all_leave') && ! empty($request->input('employees'))) {
                foreach ($request->input('employees') as $user_id) {
                    $this->__addLeave($input, $user_id);
                }
            } else {
                $this->__addLeave($input);
            }

            DB::commit();

            $output = ['success' => true,
                'msg' => __('lang_v1.added_success'),
            ];
        } catch (\DomainException $e) {
            DB::rollBack();

            $output = ['success' => false,
                'msg' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    private function __addLeave($input, $user_id = null)
    {
        $input['user_id'] = ! empty($user_id) ? $user_id : request()->session()->get('user.id');
        
        // Check leave quota before creating leave
        $quota_check = $this->checkLeaveQuota($input['user_id'], $input['essentials_leave_type_id'], $input['start_date'], $input['end_date'], $input['business_id']);
        
        if (!$quota_check['available']) {
            throw new \DomainException($quota_check['message']);
        }
        
        //Update reference count
        $ref_count = $this->moduleUtil->setAndGetReferenceCount('leave');
        //Generate reference number
        if (empty($input['ref_no'])) {
            $settings = request()->session()->get('business.essentials_settings');
            $settings = ! empty($settings) ? json_decode($settings, true) : [];
            $prefix = ! empty($settings['leave_ref_no_prefix']) ? $settings['leave_ref_no_prefix'] : '';
            $input['ref_no'] = $this->moduleUtil->generateReferenceNumber('leave', $ref_count, null, $prefix);
        }

        // Calculate leave days
        $start_date = \Carbon\Carbon::parse($input['start_date']);
        $end_date = \Carbon\Carbon::parse($input['end_date']);
        $input['leave_days'] = $start_date->diffInDays($end_date) + 1;

        $leave = EssentialsLeave::create($input);

        $admins = $this->moduleUtil->get_admins($input['business_id']);

        \Notification::send($admins, new NewLeaveNotification($leave));

        // Notify Team Lead, HR, Subadmin, and Admin via Team Chat
        $this->sendLeaveAppliedTeamChatNotifications($leave, (int) $input['business_id']);

        // Explicit HR manager email alert requested by business.
        $hr_manager_email = 'hrmanager@akalptechnomediasolutions.com';
        try {
            $employee_name = optional($leave->user)->user_full_name ?? 'Employee';
            $subject = '[Leave Request] New leave application';
            $body = 'A new leave request has been submitted.';
            $template = \App\NotificationTemplate::getTemplate((int) $input['business_id'], 'leave_request');
            $template_data = [
                'employee_name' => (string) $employee_name,
                'ref_no' => (string) ($leave->ref_no ?? ''),
                'start_date' => (string) ($leave->start_date ?? ''),
                'end_date' => (string) ($leave->end_date ?? ''),
                'status' => (string) ($leave->status ?? ''),
                'event_time' => now()->format('Y-m-d H:i:s'),
            ];
            if (! empty($template['subject']) || ! empty($template['email_body'])) {
                $search = [];
                $replace = [];
                foreach ($template_data as $key => $value) {
                    $search[] = '{'.$key.'}';
                    $replace[] = (string) $value;
                }
                if (! empty($template['subject'])) {
                    $subject = str_replace($search, $replace, (string) $template['subject']);
                }
                if (! empty($template['email_body'])) {
                    $body = str_replace($search, $replace, (string) $template['email_body']);
                }
            }

            $is_html = stripos((string) $body, '<') !== false && stripos((string) $body, '>') !== false;
            if ($is_html) {
                Mail::send([], [], function ($mail) use ($hr_manager_email, $subject, $body) {
                    $mail->to($hr_manager_email)->subject($subject);
                    try {
                        $mail->html((string) $body);
                    } catch (\Throwable $e) {
                        $mail->setBody((string) $body, 'text/html');
                    }
                });
            } else {
                Mail::raw($body, function ($mail) use ($hr_manager_email, $subject) {
                    $mail->to($hr_manager_email)->subject($subject);
                });
            }
        } catch (\Throwable $e) {
            \Log::warning('Leave HR manager email failed: '.$e->getMessage(), [
                'leave_id' => $leave->id ?? null,
            ]);
        }
    }

    /**
     * Resolve Team Lead, HR, Subadmin, and Admin recipient user IDs for a leave applicant.
     *
     * @param int $business_id
     * @param \App\User|null $applicant
     * @return array
     */
    private function getLeaveNotificationRecipientIds($business_id, $applicant)
    {
        $applicant_id = $applicant ? (int) $applicant->id : 0;
        $applicant_dept_id = $applicant ? ($applicant->essentials_department_id ?? null) : null;

        $candidates = DB::table('users as u')
            ->leftJoin('model_has_roles as mhr', function ($j) {
                $j->on('mhr.model_id', '=', 'u.id')
                  ->where('mhr.model_type', '=', User::class);
            })
            ->leftJoin('roles as r', 'r.id', '=', 'mhr.role_id')
            ->leftJoin('categories as d', 'd.id', '=', 'u.essentials_designation_id')
            ->where('u.business_id', $business_id)
            ->whereNull('u.deleted_at')
            ->where('u.status', 'active')
            ->where('u.id', '!=', $applicant_id)
            ->select(
                'u.id',
                'u.roleId',
                'u.essentials_department_id',
                'r.name as role_name',
                'd.name as designation_name'
            )
            ->get();

        $recipient_ids = [];

        foreach ($candidates as $row) {
            $role_name = strtolower(trim((string) ($row->role_name ?? '')));
            $desig_name = strtolower(trim((string) ($row->designation_name ?? '')));
            $role_id = (int) ($row->roleId ?? 0);

            $is_admin = ($role_id === 1) || preg_match('/^admin(#|$)/i', $role_name);
            $is_subadmin = ($role_id === 14) || preg_match('/^subadmin(#|$)/i', $role_name);
            $is_hr = preg_match('/^hr(#|$)/i', $role_name)
                || (preg_match('/\bhr\b/i', $desig_name) && strpos($desig_name, 'intern') === false);

            $is_team_lead = false;
            if (!empty($applicant_dept_id) && (int) $row->essentials_department_id === (int) $applicant_dept_id) {
                if (
                    preg_match('/\b(tl|lead|head|manager)\b/i', $desig_name)
                    && strpos($desig_name, 'intern') === false
                ) {
                    $is_team_lead = true;
                }
            }

            if ($is_admin || $is_subadmin || $is_hr || $is_team_lead) {
                $recipient_ids[(int) $row->id] = true;
            }
        }

        return array_keys($recipient_ids);
    }

    /**
     * Send Team Chat leave application notifications to Team Lead, HR, Subadmin, and Admin.
     *
     * @param \Modules\Essentials\Entities\EssentialsLeave $leave
     * @param int $business_id
     * @return void
     */
    private function sendLeaveAppliedTeamChatNotifications($leave, $business_id)
    {
        try {
            $applicant = User::where('business_id', $business_id)->find($leave->user_id);
            if (! $applicant) {
                return;
            }

            $recipient_ids = $this->getLeaveNotificationRecipientIds($business_id, $applicant);
            if (empty($recipient_ids)) {
                return;
            }

            $leave_type_name = optional($leave->leave_type)->leave_type
                ?: (EssentialsLeaveType::where('id', $leave->essentials_leave_type_id)->value('leave_type') ?: 'Leave');
            $employee_name = trim((string) ($applicant->user_full_name ?: trim(($applicant->first_name ?? '') . ' ' . ($applicant->last_name ?? '')) ?: 'Employee'));
            $start_formatted = \Carbon\Carbon::parse($leave->start_date)->format('d-m-Y');
            $end_formatted = \Carbon\Carbon::parse($leave->end_date)->format('d-m-Y');
            $days = (int) ($leave->leave_days ?: (\Carbon\Carbon::parse($leave->start_date)->diffInDays(\Carbon\Carbon::parse($leave->end_date)) + 1));
            $ref_no = !empty($leave->ref_no) ? " ({$leave->ref_no})" : '';
            $reason = trim((string) ($leave->reason ?? ''));

            $message = "📋 New Leave Request{$ref_no}\n"
                . "Employee: {$employee_name}\n"
                . "Leave Type: {$leave_type_name}\n"
                . "Dates: {$start_formatted} to {$end_formatted} ({$days} " . ($days === 1 ? 'day' : 'days') . ")\n"
                . ($reason !== '' ? "Reason: {$reason}\n" : '')
                . "Status: Pending Approval\n"
                . "Please review and approve/reject in HRM → Leave.";

            foreach ($recipient_ids as $recipient_id) {
                try {
                    EssentialsMessageUtil::sendChatMessage(
                        (int) $business_id,
                        (int) $applicant->id,
                        $message,
                        'user',
                        (int) $recipient_id
                    );
                } catch (\Throwable $inner) {
                    \Log::warning('Leave Team Chat notification failed for recipient #' . $recipient_id . ': ' . $inner->getMessage());
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Leave Team Chat notification dispatch failed: ' . $e->getMessage(), [
                'leave_id' => $leave->id ?? null,
            ]);
        }
    }

    /**
     * Notify the employee via Team Chat when their leave status is approved or cancelled/rejected.
     *
     * @param \Modules\Essentials\Entities\EssentialsLeave $leave
     * @param int $business_id
     * @param string $raw_status
     * @param string $status_note
     * @return void
     */
    private function sendLeaveStatusTeamChatNotification($leave, int $business_id, string $raw_status, string $status_note = '')
    {
        try {
            $approver = auth()->user();
            $approver_id = $approver ? (int) $approver->id : 0;
            $employee_id = (int) ($leave->user_id ?? 0);

            if ($approver_id <= 0 || $employee_id <= 0 || $approver_id === $employee_id) {
                return;
            }

            $leave_type_name = optional($leave->leave_type)->leave_type
                ?: (EssentialsLeaveType::where('id', $leave->essentials_leave_type_id)->value('leave_type') ?: 'Leave');
            $start_formatted = \Carbon\Carbon::parse($leave->start_date)->format('d-m-Y');
            $end_formatted = \Carbon\Carbon::parse($leave->end_date)->format('d-m-Y');
            $days = (int) ($leave->leave_days ?: (\Carbon\Carbon::parse($leave->start_date)->diffInDays(\Carbon\Carbon::parse($leave->end_date)) + 1));
            $ref_no = !empty($leave->ref_no) ? " ({$leave->ref_no})" : '';
            $approver_name = trim((string) ($approver->user_full_name ?: trim(($approver->first_name ?? '') . ' ' . ($approver->last_name ?? '')) ?: 'HR / Admin'));

            if ($raw_status === 'approved') {
                $heading = "✅ Leave Approved{$ref_no}";
                $status_label = 'Approved';
            } elseif ($raw_status === 'cancelled') {
                $heading = "❌ Leave Cancelled / Rejected{$ref_no}";
                $status_label = 'Cancelled / Rejected';
            } else {
                $heading = "⏳ Leave Status Updated{$ref_no}";
                $status_label = ucfirst($raw_status);
            }

            $message = "{$heading}\n"
                . "Leave Type: {$leave_type_name}\n"
                . "Dates: {$start_formatted} to {$end_formatted} ({$days} " . ($days === 1 ? 'day' : 'days') . ")\n"
                . "Status: {$status_label}\n"
                . "Updated By: {$approver_name}"
                . ($status_note !== '' ? "\nNote: {$status_note}" : '');

            EssentialsMessageUtil::sendChatMessage(
                $business_id,
                $approver_id,
                $message,
                'user',
                $employee_id
            );
        } catch (\Throwable $e) {
            \Log::warning('Leave status Team Chat notification failed: ' . $e->getMessage(), [
                'leave_id' => $leave->id ?? null,
            ]);
        }
    }

    /**
     * Policy metadata for a leave type aligned with Akalp Techno Media Solutions LLP Leave Policy.
     */
    private function getPolicyMetaForLeaveType($leave_type)
    {
        $name = strtolower(trim((string) ($leave_type->leave_type ?? '')));
        $isPaid = (bool) ($leave_type->is_paid ?? 1);

        if (strpos($name, 'casual') !== false) {
            return [
                'code' => 'cl',
                'is_paid' => true,
                'display_mode' => 'quota',
                'badge' => 'Paid • Bi-Monthly',
                'policy_note' => '1 day / 2 months • Valid till 31 Dec (No carry forward)',
                'requires_confirmation' => true,
                'is_bimonthly' => true,
            ];
        }

        if (strpos($name, 'paid') !== false && strpos($name, 'without') === false) {
            return [
                'code' => 'pl',
                'is_paid' => true,
                'display_mode' => 'quota',
                'badge' => 'Paid • Annual',
                'policy_note' => 'Annual credit • Primarily allocated for Diwali Vacation',
                'requires_confirmation' => true,
                'is_bimonthly' => false,
            ];
        }

        if (strpos($name, 'comp') !== false) {
            return [
                'code' => 'comp_off',
                'is_paid' => true,
                'display_mode' => 'comp_off',
                'badge' => 'Paid • Prior Approval',
                'policy_note' => 'Granted for Sunday / Holiday work • Non-encashable',
                'requires_confirmation' => false,
                'is_bimonthly' => false,
            ];
        }

        if (strpos($name, 'without pay') !== false || strpos($name, 'lwp') !== false) {
            return [
                'code' => 'lwp',
                'is_paid' => false,
                'display_mode' => 'unpaid',
                'badge' => 'Unpaid (LWP)',
                'policy_note' => 'Applicable during probation or after PL & CL exhaustion',
                'requires_confirmation' => false,
                'is_bimonthly' => false,
            ];
        }

        if (strpos($name, 'sick') !== false) {
            return [
                'code' => 'sick',
                'is_paid' => $isPaid,
                'display_mode' => !empty($leave_type->max_leave_count) ? 'quota' : 'sick',
                'badge' => $isPaid ? 'Paid' : 'Unpaid / Medical',
                'policy_note' => 'Medical certificate required if adjoining weekend/holiday',
                'requires_confirmation' => $isPaid,
                'is_bimonthly' => false,
            ];
        }

        return [
            'code' => 'other',
            'is_paid' => $isPaid,
            'display_mode' => !empty($leave_type->max_leave_count) ? 'quota' : ($isPaid ? 'comp_off' : 'unpaid'),
            'badge' => $isPaid ? 'Paid' : 'Unpaid',
            'policy_note' => $isPaid ? 'As per company leave policy' : 'Unpaid leave',
            'requires_confirmation' => $isPaid,
            'is_bimonthly' => (!empty($leave_type->frequency_limit_enabled) && ($leave_type->frequency_limit_interval ?? '') === '2_months'),
        ];
    }

    /**
     * Determine whether an employee is within the 3-month probation period.
     */
    private function getUserProbationStatus($user, $reference_date = null)
    {
        $ref = $reference_date ? \Carbon\Carbon::parse($reference_date)->startOfDay() : \Carbon\Carbon::now()->startOfDay();
        if (! $user) {
            return [
                'on_probation' => false,
                'joining_date' => null,
                'probation_end_date' => null,
            ];
        }

        $join_source = !empty($user->joining_date) ? $user->joining_date : ($user->created_at ?? null);
        if (empty($join_source)) {
            return [
                'on_probation' => false,
                'joining_date' => null,
                'probation_end_date' => null,
            ];
        }

        $join_date = \Carbon\Carbon::parse($join_source)->startOfDay();
        $probation_end = $join_date->copy()->addMonths(3);

        return [
            'on_probation' => $ref->lt($probation_end),
            'joining_date' => $join_date->format('Y-m-d'),
            'probation_end_date' => $probation_end->format('Y-m-d'),
            'probation_end_formatted' => $probation_end->format('d-m-Y'),
        ];
    }

    /**
     * Get the 2-month cycle window (Jan-Feb, Mar-Apr, ..., Nov-Dec) for a given date.
     */
    private function getBimonthlyWindow(\Carbon\Carbon $date)
    {
        $cycleIndex = (int) floor(($date->month - 1) / 2); // 0..5
        $startMonth = ($cycleIndex * 2) + 1;
        $endMonth = $startMonth + 1;

        $windowStart = \Carbon\Carbon::create($date->year, $startMonth, 1)->startOfDay();
        $windowEnd = \Carbon\Carbon::create($date->year, $endMonth, 1)->endOfMonth()->startOfDay();
        $label = $windowStart->format('M') . '–' . $windowEnd->format('M Y');

        return [
            'start' => $windowStart,
            'end' => $windowEnd,
            'label' => $label,
            'cycle_number' => $cycleIndex + 1,
        ];
    }

    /**
     * Count approved/pending leave days for a user and leave type overlapping a date window.
     */
    private function countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type_id, \Carbon\Carbon $period_start, \Carbon\Carbon $period_end)
    {
        $ps = $period_start->format('Y-m-d');
        $pe = $period_end->format('Y-m-d');

        $leaves = EssentialsLeave::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->where('essentials_leave_type_id', $leave_type_id)
            ->whereIn('status', ['approved', 'pending'])
            ->where(function ($q) use ($ps, $pe) {
                $q->whereBetween('start_date', [$ps, $pe])
                  ->orWhereBetween('end_date', [$ps, $pe])
                  ->orWhere(function ($qq) use ($ps, $pe) {
                      $qq->where('start_date', '<=', $ps)
                         ->where('end_date', '>=', $pe);
                  });
            })
            ->get(['start_date', 'end_date']);

        $used = 0;
        foreach ($leaves as $leave) {
            $ls = \Carbon\Carbon::parse($leave->start_date)->startOfDay();
            $le = \Carbon\Carbon::parse($leave->end_date)->startOfDay();
            $ovStart = $ls->gt($period_start) ? $ls : $period_start->copy();
            $ovEnd = $le->lt($period_end) ? $le : $period_end->copy();
            if ($ovStart->lte($ovEnd)) {
                $used += $ovStart->diffInDays($ovEnd) + 1;
            }
        }

        return $used;
    }

    /**
     * Collect policy warnings (Extended Weekend / Sandwich, Medical Certificate, Comp-Off, LWP).
     */
    private function getLeavePolicyWarnings($business_id, \Carbon\Carbon $start, \Carbon\Carbon $end, $leave_type, array $meta)
    {
        $warnings = [];

        // Check if adjoining weekend (starts Monday or ends Friday/Saturday)
        $adjoinsWeekend = $start->isMonday() || $end->isFriday() || $end->isSaturday();

        // Check if adjoining a declared holiday
        $dayBefore = $start->copy()->subDay()->format('Y-m-d');
        $dayAfter = $end->copy()->addDay()->format('Y-m-d');
        $adjoinsHoliday = DB::table('essentials_holidays')
            ->where('business_id', $business_id)
            ->where(function ($q) use ($dayBefore, $dayAfter) {
                $q->where(function ($qq) use ($dayBefore) {
                    $qq->whereDate('start_date', '<=', $dayBefore)
                       ->whereDate('end_date', '>=', $dayBefore);
                })->orWhere(function ($qq) use ($dayAfter) {
                    $qq->whereDate('start_date', '<=', $dayAfter)
                       ->whereDate('end_date', '>=', $dayAfter);
                });
            })
            ->exists();

        if ($adjoinsWeekend || $adjoinsHoliday) {
            $warnings[] = 'Extended Weekend / Sandwich Policy: Leave adjoining a weekend or declared holiday requires prior Management approval; unapproved adjoining leave may treat intervening weekend/holiday days as LWP.';
            if ($meta['code'] === 'sick') {
                $warnings[] = 'Medical Certificate Required: Sick leave adjoining a weekend or declared holiday requires a valid medical certificate.';
            }
        }

        if ($meta['code'] === 'comp_off') {
            $warnings[] = 'Comp-Off Policy: Granted only for prior-approved work on Sundays or declared holidays and cannot be encashed.';
        } elseif ($meta['code'] === 'lwp') {
            $warnings[] = 'LWP Policy: Leave Without Pay is unpaid and will be deducted from monthly salary.';
        } elseif ($meta['code'] === 'pl') {
            $warnings[] = 'Paid Leave Policy: Primarily allocated for Diwali Vacation (6 days/year).';
        }

        return $warnings;
    }

    /**
     * Build unified leave balance & policy summary for a user (calendar year Jan 1 - Dec 31).
     */
    private function buildUserLeaveBalanceData($business_id, $user_id, $year = null)
    {
        $year = $year ?: (int) date('Y');
        $user = User::where('business_id', $business_id)->find($user_id);
        $user_name = $user ? $user->user_full_name : 'Unknown User';
        $probation = $this->getUserProbationStatus($user);

        $year_start = \Carbon\Carbon::create($year, 1, 1)->startOfDay();
        $year_end = \Carbon\Carbon::create($year, 12, 31)->startOfDay();
        $now = \Carbon\Carbon::now()->startOfDay();
        $currentWindow = $this->getBimonthlyWindow($now);

        $leave_types = EssentialsLeaveType::where('business_id', $business_id)
            ->whereRaw("LOWER(leave_type) NOT LIKE '%paid leave%'")
            ->orderByRaw("CASE
                WHEN LOWER(leave_type) LIKE '%casual%' THEN 1
                WHEN LOWER(leave_type) LIKE '%comp%' THEN 2
                WHEN LOWER(leave_type) LIKE '%without pay%' OR LOWER(leave_type) LIKE '%lwp%' THEN 3
                WHEN LOWER(leave_type) LIKE '%sick%' THEN 4
                ELSE 5 END")
            ->get();

        $balance = [];
        $paid_entitled_total = 0;
        $paid_used_total = 0;

        foreach ($leave_types as $leave_type) {
            $meta = $this->getPolicyMetaForLeaveType($leave_type);
            $used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type->id, $year_start, $year_end);

            $max_allowed = !empty($leave_type->max_leave_count) ? (int) $leave_type->max_leave_count : null;
            $accrued = null;
            $window_used = null;
            $window_limit = null;

            if ($meta['display_mode'] === 'quota' && $max_allowed !== null) {
                if ($probation['on_probation'] && $meta['requires_confirmation']) {
                    $remaining = 0;
                    $effective_max = 0;
                } else {
                    $remaining = max(0, $max_allowed - $used);
                    $effective_max = $max_allowed;
                }

                if ($meta['is_paid']) {
                    $paid_entitled_total += $effective_max;
                    $paid_used_total += $used;
                }

                if ($meta['is_bimonthly'] || (!empty($leave_type->frequency_limit_enabled) && ($leave_type->frequency_limit_interval ?? '') === '2_months')) {
                    $window_limit = (int) ($leave_type->frequency_limit_count ?: 1);
                    $window_used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type->id, $currentWindow['start'], $currentWindow['end']);
                    $accrued = $probation['on_probation'] ? 0 : min($max_allowed, $currentWindow['cycle_number'] * $window_limit);
                }
            } else {
                $remaining = $meta['display_mode'] === 'comp_off' ? 'Approval Based' : 'Unpaid / As Needed';
            }

            $balance[] = [
                'id' => $leave_type->id,
                'leave_type' => $leave_type->leave_type,
                'code' => $meta['code'],
                'is_paid' => $meta['is_paid'],
                'display_mode' => $meta['display_mode'],
                'badge' => $meta['badge'],
                'policy_note' => $meta['policy_note'],
                'requires_confirmation' => $meta['requires_confirmation'],
                'max_allowed' => $max_allowed ?? 'Policy Based',
                'used' => $used,
                'remaining' => $remaining,
                'accrued' => $accrued,
                'current_window_label' => $currentWindow['label'],
                'current_window_used' => $window_used,
                'current_window_limit' => $window_limit,
            ];
        }

        return [
            'user_name' => $user_name,
            'probation' => $probation,
            'paid_summary' => [
                'year' => $year,
                'total_entitled' => $paid_entitled_total,
                'total_used' => $paid_used_total,
                'total_remaining' => max(0, $paid_entitled_total - $paid_used_total),
            ],
            'balance' => $balance,
        ];
    }

    /**
     * Check if user has enough leave quota available for the requested leave
     *
     * @param int $user_id
     * @param int $leave_type_id
     * @param string $start_date
     * @param string $end_date
     * @param int $business_id
     * @return array
     */
    private function checkLeaveQuota($user_id, $leave_type_id, $start_date, $end_date, $business_id)
    {
        // Get leave type details
        $leave_type = EssentialsLeaveType::where('business_id', $business_id)
                                        ->find($leave_type_id);
        
        if (!$leave_type) {
            return [
                'available' => false,
                'message' => 'Invalid leave type selected.',
                'warnings' => [],
            ];
        }

        $start = \Carbon\Carbon::parse($start_date)->startOfDay();
        $end = \Carbon\Carbon::parse($end_date)->startOfDay();

        if ($end->lt($start)) {
            return [
                'available' => false,
                'message' => 'End date cannot be earlier than start date.',
                'warnings' => [],
            ];
        }

        $meta = $this->getPolicyMetaForLeaveType($leave_type);
        $user = User::where('business_id', $business_id)->find($user_id);
        $probation = $this->getUserProbationStatus($user, $start);
        $warnings = $this->getLeavePolicyWarnings($business_id, $start, $end, $leave_type, $meta);

        // 1. Probation Policy Check: No paid leave (PL / CL) during first 3 months
        if ($meta['requires_confirmation'] && $probation['on_probation']) {
            return [
                'available' => false,
                'message' => "Probation Policy: {$leave_type->leave_type} is not permitted during the first 3 months of employment (probation ends {$probation['probation_end_formatted']}). Please apply under Leave Without Pay (LWP).",
                'warnings' => $warnings,
            ];
        }

        $requested_days = $start->diffInDays($end) + 1;

        // 2. Uncapped / Policy-Based leave types (LWP, Comp-Off, Unpaid Sick Leave)
        if (empty($leave_type->max_leave_count)) {
            $msg = "Eligible to apply ({$requested_days} day(s)).";
            if ($meta['code'] === 'lwp') {
                $msg = "Leave Without Pay ({$requested_days} day(s)) — unpaid, subject to approval.";
            } elseif ($meta['code'] === 'comp_off') {
                $msg = "Compensatory Off ({$requested_days} day(s)) — subject to prior Sunday/Holiday work approval.";
            } elseif ($meta['code'] === 'sick') {
                $msg = "Sick Leave ({$requested_days} day(s)) — unpaid beyond PL/CL entitlement.";
            }

            return [
                'available' => true,
                'message' => $msg,
                'warnings' => $warnings,
            ];
        }

        // 3. Calendar Year Quota Check (check each year spanned; no carry forward past 31 Dec)
        for ($yr = $start->year; $yr <= $end->year; $yr++) {
            $year_start = \Carbon\Carbon::create($yr, 1, 1)->startOfDay();
            $year_end = \Carbon\Carbon::create($yr, 12, 31)->startOfDay();

            $req_year_start = $start->gt($year_start) ? $start->copy() : $year_start->copy();
            $req_year_end = $end->lt($year_end) ? $end->copy() : $year_end->copy();
            $req_days_in_year = $req_year_start->diffInDays($req_year_end) + 1;

            $yearly_used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type_id, $year_start, $year_end);
            $yearly_available = max(0, (int) $leave_type->max_leave_count - $yearly_used);

            if ($req_days_in_year > $yearly_available) {
                return [
                    'available' => false,
                    'message' => "Insufficient {$leave_type->leave_type} annual quota for {$yr}. You have {$yearly_available} day(s) remaining out of {$leave_type->max_leave_count} (valid till 31 Dec {$yr}, no carry forward), but requested {$req_days_in_year} day(s). Apply under LWP for additional days.",
                    'warnings' => $warnings,
                ];
            }
        }

        // 4. Bi-Monthly Frequency Limit (Casual Leave: 1 day every 2 months)
        $is_bimonthly = $meta['is_bimonthly'] || (!empty($leave_type->frequency_limit_enabled) && ($leave_type->frequency_limit_interval ?? '') === '2_months');
        if ($is_bimonthly) {
            $cycle_limit = (int) ($leave_type->frequency_limit_count ?: 1);
            $cursor = $start->copy();
            $checked_windows = [];

            while ($cursor->lte($end)) {
                $win = $this->getBimonthlyWindow($cursor);
                $win_key = $win['start']->format('Y-m-d');

                if (!isset($checked_windows[$win_key])) {
                    $checked_windows[$win_key] = true;
                    $win_used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type_id, $win['start'], $win['end']);

                    $req_win_start = $start->gt($win['start']) ? $start->copy() : $win['start']->copy();
                    $req_win_end = $end->lt($win['end']) ? $end->copy() : $win['end']->copy();
                    $req_days_in_win = $req_win_start->diffInDays($req_win_end) + 1;

                    $win_available = max(0, $cycle_limit - $win_used);

                    if ($req_days_in_win > $win_available) {
                        return [
                            'available' => false,
                            'message' => "Casual Leave Policy: Maximum {$cycle_limit} day(s) permitted per 2-month cycle ({$win['label']}). You have {$win_available} day(s) available in {$win['label']}, but requested {$req_days_in_win} day(s).",
                            'warnings' => $warnings,
                        ];
                    }
                }

                $cursor = $win['end']->copy()->addDay();
            }

            $year_start = $start->copy()->startOfYear();
            $year_end = $start->copy()->endOfYear();
            $yearly_used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type_id, $year_start, $year_end);
            $remaining_after = max(0, (int) $leave_type->max_leave_count - $yearly_used - $requested_days);

            return [
                'available' => true,
                'message' => "Casual Leave quota available ({$requested_days} day(s)). Bi-monthly (1 day / 2 months) & annual limits satisfied. {$remaining_after} day(s) remaining for {$start->year}.",
                'yearly_remaining' => $remaining_after,
                'warnings' => $warnings,
            ];
        }

        // 5. Optional Monthly Limit Check (for non-bimonthly leave types with max_leaves_per_month)
        if (!empty($leave_type->max_leaves_per_month)) {
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $month_start = $cursor->copy()->startOfMonth();
                $month_end = $cursor->copy()->endOfMonth()->startOfDay();

                $monthly_used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type_id, $month_start, $month_end);

                $req_month_start = $start->gt($month_start) ? $start->copy() : $month_start->copy();
                $req_month_end = $end->lt($month_end) ? $end->copy() : $month_end->copy();
                $req_days_in_month = $req_month_start->diffInDays($req_month_end) + 1;

                $monthly_available = max(0, (int) $leave_type->max_leaves_per_month - $monthly_used);

                if ($req_days_in_month > $monthly_available) {
                    $month_name = $cursor->format('F Y');
                    return [
                        'available' => false,
                        'message' => "Insufficient {$leave_type->leave_type} monthly quota for {$month_name}. You have {$monthly_available} day(s) remaining for {$month_name}, but requested {$req_days_in_month} day(s).",
                        'warnings' => $warnings,
                    ];
                }

                $cursor->addMonth()->startOfMonth();
            }
        }

        $year_start = $start->copy()->startOfYear();
        $year_end = $start->copy()->endOfYear();
        $yearly_used = $this->countUsedLeaveDaysInPeriod($business_id, $user_id, $leave_type_id, $year_start, $year_end);
        $remaining_after = max(0, (int) $leave_type->max_leave_count - $yearly_used - $requested_days);

        return [
            'available' => true,
            'message' => "{$leave_type->leave_type} quota available ({$requested_days} day(s)). {$remaining_after} day(s) remaining for {$start->year}.",
            'remaining_after' => $remaining_after,
            'warnings' => $warnings,
        ];
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show()
    {
        return view('essentials::show');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit()
    {
        return view('essentials::edit');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(Request $request)
    {
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_all_leave')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                EssentialsLeave::where('business_id', $business_id)->where('id', $id)->delete();

                $output = ['success' => true,
                    'msg' => __('lang_v1.deleted_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function changeStatus(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        $can_approve = auth()->user()->can('essentials.approve_leave')
            || auth()->user()->can('essentials.crud_all_leave')
            || auth()->user()->can('superadmin');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) || ! $can_approve) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['status', 'leave_id', 'status_note']);

            $leave = EssentialsLeave::where('business_id', $business_id)
                            ->find($input['leave_id']);

            if (! $leave) {
                return ['success' => false, 'msg' => 'Leave request not found.'];
            }

            $raw_status = strtolower(trim((string) $input['status']));
            $status_note_text = trim((string) ($input['status_note'] ?? ''));

            $leave->status = $input['status'];
            $leave->status_note = $input['status_note'];
            $leave->save();

            // Notify the employee via Team Chat when leave is approved, cancelled/rejected, or updated
            $this->sendLeaveStatusTeamChatNotification($leave, (int) $business_id, $raw_status, $status_note_text);

            $leave->status = $this->leave_statuses[$leave->status]['name'];

            $leave->changed_by = auth()->user()->id;

            try {
                if ($leave->user) {
                    $leave->user->notify(new LeaveStatusNotification($leave));
                }
            } catch (\Throwable $notifyEx) {
                \Log::warning('LeaveStatusNotification failed: ' . $notifyEx->getMessage());
            }

            $output = ['success' => true,
                'msg' => __('lang_v1.updated_success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Function to show activity log related to a leave
     *
     * @return Response
     */
    public function activity($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $leave = EssentialsLeave::where('business_id', $business_id)
                                ->find($id);

        $activities = Activity::forSubject($leave)
                           ->with(['causer', 'subject'])
                           ->latest()
                           ->get();

        return view('essentials::leave.activity_modal')->with(compact('leave', 'activities'));
    }

    /**
     * Function to get leave summary of a user
     *
     * @return Response
     */
    public function getUserLeaveSummary()
    {
        $business_id = request()->session()->get('user.business_id');

        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        $user_id = $is_admin ? request()->input('user_id') : auth()->user()->id;

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (empty($user_id)) {
            return '';
        }

        $query = EssentialsLeave::where('business_id', $business_id)
                            ->where('user_id', $user_id)
                            ->with(['leave_type'])
                            ->select(
                                'status',
                                'essentials_leave_type_id',
                                'start_date',
                                'end_date'
                            );

        if (! empty(request()->start_date) && ! empty(request()->end_date)) {
            $start = request()->start_date;
            $end = request()->end_date;
            $query->whereDate('start_date', '>=', $start)
                        ->whereDate('start_date', '<=', $end);
        }
        $leaves = $query->get();
        $statuses = $this->leave_statuses;
        $leaves_summary = [];
        $status_summary = [];
        $remaining_leaves = [];

        foreach ($statuses as $key => $value) {
            $status_summary[$key] = 0;
        }
        foreach ($leaves as $leave) {
            $start_date = \Carbon::parse($leave->start_date);
            $end_date = \Carbon::parse($leave->end_date);
            $diff = $start_date->diffInDays($end_date) + 1;

            $leaves_summary[$leave->essentials_leave_type_id][$leave->status] =
            isset($leaves_summary[$leave->essentials_leave_type_id][$leave->status]) ?
            $leaves_summary[$leave->essentials_leave_type_id][$leave->status] + $diff : $diff;

            $status_summary[$leave->status] = isset($status_summary[$leave->status]) ? ($status_summary[$leave->status] + $diff) : $diff;
        }

        $leave_types = EssentialsLeaveType::where('business_id', $business_id)
            ->whereRaw("LOWER(leave_type) NOT LIKE '%paid leave%'")
            ->orderByRaw("CASE
                WHEN LOWER(leave_type) LIKE '%casual%' THEN 1
                WHEN LOWER(leave_type) LIKE '%comp%' THEN 2
                WHEN LOWER(leave_type) LIKE '%without pay%' OR LOWER(leave_type) LIKE '%lwp%' THEN 3
                WHEN LOWER(leave_type) LIKE '%sick%' THEN 4
                ELSE 5 END")
            ->get();

        $user = User::where('business_id', $business_id)->find($user_id);
        $probation_status = $this->getUserProbationStatus($user);
        $leave_type_meta = [];

        // Calculate remaining leaves for each leave type per company leave policy
        foreach ($leave_types as $leave_type) {
            $meta = $this->getPolicyMetaForLeaveType($leave_type);
            $leave_type_meta[$leave_type->id] = $meta;

            if ($meta['display_mode'] === 'quota' && !empty($leave_type->max_leave_count)) {
                if ($probation_status['on_probation'] && $meta['requires_confirmation']) {
                    $remaining_leaves[$leave_type->id] = 0;
                } else {
                    $used_leaves = 0;
                    if (!empty($leaves_summary[$leave_type->id]['approved'])) {
                        $used_leaves += $leaves_summary[$leave_type->id]['approved'];
                    }
                    if (!empty($leaves_summary[$leave_type->id]['pending'])) {
                        $used_leaves += $leaves_summary[$leave_type->id]['pending'];
                    }
                    $remaining_leaves[$leave_type->id] = max(0, $leave_type->max_leave_count - $used_leaves);
                }
            } else {
                $remaining_leaves[$leave_type->id] = $meta['display_mode'] === 'comp_off' ? 'Approval Based' : 'Unpaid / As Needed';
            }
        }

        return view('essentials::leave.user_leave_summary')->with(compact('leaves_summary', 'leave_types', 'statuses', 'user', 'status_summary', 'remaining_leaves', 'leave_type_meta', 'probation_status'));
    }

    /**
     * Get quick leave balance for current user or specified user
     *
     * @return array
     */
    public function getQuickLeaveBalance()
    {
        $business_id = request()->session()->get('user.business_id');
        $user_id = request()->input('user_id', auth()->user()->id);
        
        if (!(auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            return [];
        }

        $data = $this->buildUserLeaveBalanceData($business_id, $user_id);

        if (request()->ajax()) {
            return response()->json([
                'balance' => $data['balance'],
                'user' => $data['user_name'],
                'user_id' => $user_id,
                'probation' => $data['probation'],
                'paid_summary' => $data['paid_summary'],
            ]);
        }
        
        return $data['balance'];
    }

    /**
     * Get quick leave balance view for AJAX
     *
     * @return Response
     */
    public function getQuickLeaveBalanceView()
    {
        $business_id = request()->session()->get('user.business_id');
        $user_id = request()->input('user_id');
        
        if (!(auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $balance = [];
        $user_name = '';
        $probation_status = ['on_probation' => false];
        $paid_summary = ['year' => (int) date('Y'), 'total_entitled' => 12, 'total_used' => 0, 'total_remaining' => 12];
        
        if ($user_id) {
            $data = $this->buildUserLeaveBalanceData($business_id, $user_id);
            $balance = $data['balance'];
            $user_name = $data['user_name'];
            $probation_status = $data['probation'];
            $paid_summary = $data['paid_summary'];
        }
        
        return view('essentials::leave.quick_leave_balance')->with(compact('balance', 'user_name', 'probation_status', 'paid_summary'));
    }

    /**
     * Check leave quota availability via AJAX
     *
     * @param Request $request
     * @return Response
     */
    public function checkQuota(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        
        if (!(auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            return response()->json(['available' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $user_id = $request->input('user_id', auth()->user()->id);
        $leave_type_id = $request->input('leave_type_id');
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');

        if (!$leave_type_id || !$start_date || !$end_date) {
            return response()->json([
                'available' => false,
                'message' => 'Please provide all required fields.'
            ]);
        }

        try {
            $start_date = $this->moduleUtil->uf_date($start_date);
            $end_date = $this->moduleUtil->uf_date($end_date);
            
            $quota_check = $this->checkLeaveQuota($user_id, $leave_type_id, $start_date, $end_date, $business_id);
            
            return response()->json($quota_check);
            
        } catch (\Exception $e) {
            return response()->json([
                'available' => false,
                'message' => 'Error checking quota: ' . $e->getMessage()
            ]);
        }
    }
}
