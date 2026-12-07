<?php

namespace Modules\Essentials\Http\Controllers;

use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\EssentialsLeaveType;
use Yajra\DataTables\Facades\DataTables;

class EssentialsLeaveTypeController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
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

        if (! auth()->user()->can('essentials.crud_leave_type')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $leave_types = EssentialsLeaveType::where('business_id', $business_id)
                        ->select(['leave_type', 'max_leave_count', 'max_leaves_per_month', 'frequency_limit_enabled', 'frequency_limit_count', 'frequency_limit_interval', 'is_paid', 'id']);

            return Datatables::of($leave_types)
                ->editColumn('leave_type', function ($row) {
                    $badge = $row->is_paid
                        ? '<span class="label label-success" style="margin-left:6px;">Paid</span>'
                        : '<span class="label label-default" style="margin-left:6px;">Unpaid / LWP</span>';
                    return e($row->leave_type) . ' ' . $badge;
                })
                ->editColumn('max_leave_count', function ($row) {
                    return !empty($row->max_leave_count) ? $row->max_leave_count . ' Days / Year' : 'As Approved / Unpaid';
                })
                ->editColumn('max_leaves_per_month', function($row) {
                    if (!empty($row->frequency_limit_enabled) && !empty($row->frequency_limit_count)) {
                        $intervalLabels = [
                            '2_months' => '2 Months',
                            'month' => 'Month',
                            'quarter' => 'Quarter',
                            'year' => 'Year',
                        ];
                        $label = $intervalLabels[$row->frequency_limit_interval] ?? $row->frequency_limit_interval;
                        return $row->frequency_limit_count . ' / ' . $label;
                    }
                    return $row->max_leaves_per_month ? $row->max_leaves_per_month . ' / Month' : 'No limit';
                })
                ->addColumn(
                    'action',
                    '<button data-href="{{action(\'\Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController@edit\', [$id])}}" class="btn btn-xs btn-primary btn-modal" data-container=".view_modal"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</button>
                    &nbsp;
                    <button data-href="{{action(\'\Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController@destroy\', [$id])}}" class="btn btn-xs btn-danger delete-leave-type"><i class="glyphicon glyphicon-trash"></i> @lang("messages.delete")</button>'
                )
                ->removeColumn('id')
                ->removeColumn('frequency_limit_enabled')
                ->removeColumn('frequency_limit_count')
                ->removeColumn('frequency_limit_interval')
                ->removeColumn('is_paid')
                ->rawColumns([0, 3])
                ->make(false);
        }

        return view('essentials::leave_type.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        if (! auth()->user()->can('essentials.crud_leave_type')) {
            abort(403, 'Unauthorized action.');
        }

        return view('essentials::create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_leave_type')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only([
                'leave_type',
                'max_leave_count',
                'leave_count_interval',
                'max_leaves_per_month',
                'frequency_limit_count',
                'frequency_limit_interval',
            ]);
            $input['is_paid'] = $request->has('is_paid') ? (int) $request->input('is_paid') : 1;
            $input['frequency_limit_enabled'] = !empty($input['frequency_limit_count']) && !empty($input['frequency_limit_interval']) ? 1 : 0;

            $input['business_id'] = $business_id;

            EssentialsLeaveType::create($input);
            $output = ['success' => true,
                'msg' => __('lang_v1.added_success'),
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
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_leave_type')) {
            abort(403, 'Unauthorized action.');
        }

        $leave_type = EssentialsLeaveType::where('business_id', $business_id)
                                        ->find($id);

        return view('essentials::leave_type.edit')->with(compact('leave_type'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_leave_type')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only([
                'leave_type',
                'max_leave_count',
                'leave_count_interval',
                'max_leaves_per_month',
                'frequency_limit_count',
                'frequency_limit_interval',
            ]);
            $input['is_paid'] = $request->has('is_paid') ? (int) $request->input('is_paid') : 1;
            $input['frequency_limit_enabled'] = !empty($input['frequency_limit_count']) && !empty($input['frequency_limit_interval']) ? 1 : 0;

            $input['business_id'] = $business_id;

            EssentialsLeaveType::where('business_id', $business_id)
                            ->where('id', $id)
                            ->update($input);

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

        if (! auth()->user()->can('essentials.crud_leave_type')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                //Check if any leave is associated with this leave type
                $exists = \Modules\Essentials\Entities\EssentialsLeave::where('essentials_leave_type_id', $id)
                                                                    ->exists();
                if (! $exists) {
                    EssentialsLeaveType::where('business_id', $business_id)
                                        ->where('id', $id)
                                        ->delete();

                    $output = ['success' => true,
                        'msg' => __('lang_v1.deleted_success'),
                    ];
                } else {
                    $output = ['success' => false,
                        'msg' => __('essentials::lang.leave_type_delete_help_text'),
                    ];
                }
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }
}
