<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Media;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use DB;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AssetManagement\Entities\Asset;
use Modules\AssetManagement\Entities\AssetTransaction;
use Yajra\DataTables\Facades\DataTables;

class AssetReportController extends Controller
{
    protected $moduleUtil;

    protected $commonUtil;

    public function __construct(ModuleUtil $moduleUtil, Util $commonUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->commonUtil = $commonUtil;
    }

    public function summary(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! auth()->user()->can('asset.view')) {
            abort(403, 'Unauthorized action.');
        }
        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            // All sums grouped purely by asset_code to handle multiple rows of same asset type
            $rows = DB::table('assets')
                ->where('assets.business_id', $business_id)
                ->select(
                    'assets.asset_code',
                    DB::raw('MIN(assets.name) as asset_name'),
                    DB::raw('MIN(assets.id) as asset_id'),
                    DB::raw('SUM(COALESCE(assets.quantity, 0)) as total_incoming_assets'),
                    DB::raw('(SELECT SUM(COALESCE(at2.quantity, 0))
                        FROM asset_transactions as at2
                        JOIN assets as a2 ON at2.asset_id = a2.id
                        WHERE at2.business_id = assets.business_id
                        AND a2.asset_code = assets.asset_code
                        AND at2.transaction_type = "consume"
                    ) as assets_consumed'),
                    DB::raw('(SELECT SUM(COALESCE(at3.quantity, 0))
                        FROM asset_transactions as at3
                        JOIN assets as a3 ON at3.asset_id = a3.id
                        WHERE at3.business_id = assets.business_id
                        AND a3.asset_code = assets.asset_code
                        AND at3.transaction_type = "allocate"
                    ) - (SELECT COALESCE(SUM(COALESCE(at4.quantity, 0)), 0)
                        FROM asset_transactions as at4
                        JOIN assets as a4 ON at4.asset_id = a4.id
                        WHERE at4.business_id = assets.business_id
                        AND a4.asset_code = assets.asset_code
                        AND at4.transaction_type = "revoke"
                    ) as assets_allocated'),
                    DB::raw('(SELECT COUNT(*)
                        FROM asset_maintenances as am
                        JOIN assets as a5 ON am.asset_id = a5.id
                        WHERE am.business_id = assets.business_id
                        AND a5.asset_code = assets.asset_code
                        AND am.status IN ("new", "in_progress")
                    ) as assets_in_maintenance')
                )
                ->groupBy('assets.asset_code', 'assets.business_id')
                ->selectRaw('SUM(COALESCE(assets.quantity, 0))
                    - COALESCE((SELECT SUM(COALESCE(at2x.quantity, 0))
                        FROM asset_transactions as at2x
                        JOIN assets as a2x ON at2x.asset_id = a2x.id
                        WHERE at2x.business_id = assets.business_id
                        AND a2x.asset_code = assets.asset_code
                        AND at2x.transaction_type = "consume"), 0)
                    - COALESCE((SELECT SUM(COALESCE(at3x.quantity, 0))
                        FROM asset_transactions as at3x
                        JOIN assets as a3x ON at3x.asset_id = a3x.id
                        WHERE at3x.business_id = assets.business_id
                        AND a3x.asset_code = assets.asset_code
                        AND at3x.transaction_type = "allocate"), 0)
                    + COALESCE((SELECT SUM(COALESCE(at4x.quantity, 0))
                        FROM asset_transactions as at4x
                        JOIN assets as a4x ON at4x.asset_id = a4x.id
                        WHERE at4x.business_id = assets.business_id
                        AND a4x.asset_code = assets.asset_code
                        AND at4x.transaction_type = "revoke"), 0)
                    as total_assets_available');

            return DataTables::of($rows)
                ->addColumn('image', function ($row) {
                    $media = Media::where('model_type', Asset::class)
                        ->where('model_id', $row->asset_id)
                        ->first();

                    if (! empty($media->file_name)) {
                        $url = url('uploads/media/' . $media->file_name);
                        return '<a href="'.$url.'" target="_blank" class="asset-report-image-link"><img src="'.$url.'" class="asset-report-thumb" /></a>';
                    }

                    return '--';
                })
                ->editColumn('asset_name', function ($row) {
                    $url = route('asset.reports.history', ['asset_id' => $row->asset_id]);
                    return '<a href="'.$url.'" class="btn-link">'.$row->asset_name.'</a>';
                })
                ->editColumn('total_assets_available', '{{@format_quantity($total_assets_available)}}')
                ->editColumn('assets_consumed', '{{@format_quantity($assets_consumed)}}')
                ->editColumn('assets_allocated', '{{@format_quantity($assets_allocated)}}')
                ->editColumn('assets_in_maintenance', '{{@format_quantity($assets_in_maintenance)}}')
                ->editColumn('total_incoming_assets', '{{@format_quantity($total_incoming_assets)}}')
                ->rawColumns(['image', 'asset_name'])
                ->make(true);
        }

        return view('assetmanagement::reports.summary');
    }


    public function history(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! auth()->user()->can('asset.view')) {
            abort(403, 'Unauthorized action.');
        }
        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $history_query = DB::table('assets as a')
                ->where('a.business_id', $business_id);

            if (! empty($request->input('asset_id'))) {
                $asset = Asset::find($request->input('asset_id'));
                if ($asset) {
                    $history_query->where('a.name', $asset->name)
                                  ->where('a.asset_code', $asset->asset_code);
                } else {
                    $history_query->where('a.id', $request->input('asset_id'));
                }
            }

            $asset_created = (clone $history_query)
                ->select(
                    DB::raw('CONCAT("A-", a.id) as event_id'),
                    'a.id as asset_id',
                    'a.asset_code',
                    'a.name as asset_name',
                    DB::raw('"created" as event_type'),
                    DB::raw('a.quantity as qty'),
                    DB::raw('a.created_at as event_datetime'),
                    DB::raw('"Asset added" as event_details'),
                    DB::raw('a.created_at as asset_created_at')
                );

            $transactions = DB::table('asset_transactions as at')
                ->join('assets as a', 'at.asset_id', '=', 'a.id')
                ->leftJoin('users as receiver', 'at.receiver', '=', 'receiver.id')
                ->where('at.business_id', $business_id)
                ->whereIn('at.transaction_type', ['allocate', 'revoke', 'consume']);

            if (! empty($request->input('asset_id'))) {
                if (isset($asset)) {
                    $transactions->where('a.name', $asset->name)
                                 ->where('a.asset_code', $asset->asset_code);
                } else {
                    $transactions->where('at.asset_id', $request->input('asset_id'));
                }
            }

            $transactions = $transactions->select(
                    DB::raw('CONCAT("T-", at.id) as event_id'),
                    'a.id as asset_id',
                    'a.asset_code',
                    'a.name as asset_name',
                    'at.transaction_type as event_type',
                    'at.quantity as qty',
                    'at.transaction_datetime as event_datetime',
                    DB::raw("CASE 
                        WHEN at.transaction_type = 'allocate' THEN CONCAT('Assigned to: ', COALESCE(receiver.first_name, ''), ' ', COALESCE(receiver.last_name, ''))
                        WHEN at.transaction_type = 'revoke' THEN 'Asset revoked'
                        WHEN at.transaction_type = 'consume' THEN CONCAT('Consumed. ', COALESCE(at.reason, ''))
                        ELSE COALESCE(at.reason, '')
                    END as event_details"),
                    DB::raw('a.created_at as asset_created_at')
                );

            $history_query = DB::query()->fromSub($asset_created->unionAll($transactions), 'asset_history');

            return DataTables::of($history_query)
                ->addColumn('image', function ($row) {
                    $media = Media::where('model_type', Asset::class)
                        ->where('model_id', $row->asset_id)
                        ->first();

                    if (! empty($media->file_name)) {
                        $url = url('uploads/media/' . $media->file_name);

                        return '<a href="'.$url.'" target="_blank" class="asset-report-image-link"><img src="'.$url.'" class="asset-report-thumb" /></a>';
                    }

                    return '--';
                })
                ->editColumn('qty', '{{@format_quantity($qty)}}')
                ->editColumn('event_datetime', '
                    @if(!empty($event_datetime))
                        @format_datetime($event_datetime)
                    @endif
                ')
                ->editColumn('asset_created_at', '
                    @if(!empty($asset_created_at))
                        @format_datetime($asset_created_at)
                    @endif
                ')
                ->editColumn('event_type', function ($row) {
                    $map = [
                        'created' => __('assetmanagement::lang.asset_created'),
                        'allocate' => __('assetmanagement::lang.asset_assigned'),
                        'revoke' => __('assetmanagement::lang.asset_revoked'),
                        'consume' => __('assetmanagement::lang.asset_consumed'),
                    ];

                    $labels = [
                        'created' => 'label-primary',
                        'allocate' => 'label-success',
                        'revoke' => 'label-warning',
                        'consume' => 'label-danger',
                    ];

                    $text = $map[$row->event_type] ?? ucfirst($row->event_type);
                    $class = $labels[$row->event_type] ?? 'label-default';

                    return '<span class="label '.$class.'">'.$text.'</span>';
                })
                ->orderColumn('event_datetime', function ($query, $order) {
                    $query->orderBy('event_datetime', $order);
                })
                ->rawColumns(['image', 'event_type'])
                ->make(true);
        }

        $assets = Asset::where('business_id', $business_id)
            ->orderBy('name')
            ->pluck('name', 'id');
        $selected_asset_id = $request->get('asset_id');

        return view('assetmanagement::reports.history')->with(compact('assets', 'selected_asset_id'));
    }
}
