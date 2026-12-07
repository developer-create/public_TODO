<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\Utils\ModuleUtil;
use App\Utils\Util;
use App\Media;
use DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Modules\AssetManagement\Entities\Asset;
use Modules\AssetManagement\Entities\AssetTransaction;
use Modules\AssetManagement\Utils\AssetUtil;
use Yajra\DataTables\Facades\DataTables;

class AssetConsumptionController extends Controller
{
    protected $moduleUtil;

    protected $commonUtil;

    protected $assetUtil;

    public function __construct(ModuleUtil $moduleUtil, Util $commonUtil, AssetUtil $assetUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->commonUtil = $commonUtil;
        $this->assetUtil = $assetUtil;
    }

    public function index(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        $this->authorizeConsumptionAction('view');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $consumptions = AssetTransaction::join('assets', 'asset_transactions.asset_id', '=', 'assets.id')
                ->leftJoin('categories as cat', 'assets.category_id', '=', 'cat.id')
                ->leftJoin('users as creator', 'asset_transactions.created_by', '=', 'creator.id')
                ->where('asset_transactions.business_id', $business_id)
                ->where('asset_transactions.transaction_type', 'consume')
                ->select(
                    'asset_transactions.id',
                    'asset_transactions.ref_no',
                    'assets.id as asset_id',
                    'assets.asset_code',
                    'cat.name as category',
                    'assets.name as asset_name',
                    'asset_transactions.quantity',
                    'assets.warehouse',
                    'asset_transactions.reason',
                    'asset_transactions.transaction_datetime',
                    DB::raw("CONCAT(COALESCE(creator.surname, ''),' ',COALESCE(creator.first_name, ''),' ',COALESCE(creator.last_name,'')) as created_by_name")
                );
            if ($this->hasDepartmentColumnInTransactions()) {
                $consumptions->addSelect('asset_transactions.department');
            } else {
                $consumptions->addSelect(DB::raw("'' as department"));
            }

            return DataTables::of($consumptions)
                ->addColumn('action', function ($row) {
                    $html = '';
                    if (auth()->user()->can('superadmin') || auth()->user()->can('asset_consumption.update')) {
                        $html .= '<button type="button" class="btn btn-xs btn-primary edit_asset_consumption" data-href="'.action([\Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class, 'edit'], [$row->id]).'"><i class="fa fa-edit"></i> '.__('messages.edit').'</button> ';
                    }
                    if (auth()->user()->can('superadmin') || auth()->user()->can('asset_consumption.delete')) {
                        $html .= '<button type="button" class="btn btn-xs btn-danger delete_asset_consumption" data-href="'.action([\Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class, 'destroy'], [$row->id]).'"><i class="fa fa-trash"></i> '.__('messages.delete').'</button>';
                    }

                    return $html;
                })
                ->addColumn('image', function ($row) {
                    $media = Media::where('model_type', Asset::class)
                        ->where('model_id', $row->asset_id)
                        ->first();

                    if (! empty($media->file_name)) {
                        $url = url('uploads/media/' . $media->file_name);
                        return '<a href="'.$url.'" target="_blank"><img src="'.$url.'" style="width:35px;height:35px;object-fit:cover;border-radius:3px;" /></a>';
                    }

                    return '--';
                })
                ->editColumn('quantity', '
                    @if(!empty($quantity))
                        {{@format_quantity($quantity)}}
                    @endif
                ')
                ->editColumn('transaction_datetime', '
                    @if(!empty($transaction_datetime))
                        @format_date($transaction_datetime)
                    @endif
                ')
                ->rawColumns(['image', 'action'])
                ->make(true);
        }

        return view('assetmanagement::asset_consumption.index');
    }

    public function create()
    {
        $business_id = request()->session()->get('user.business_id');

        $this->authorizeConsumptionAction('create');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $assets = Asset::forConsumptionDropdown($business_id);
            $departments = $this->getDepartmentOptions($business_id);
            $warehouse_options = $this->getWarehouseOptions();

            return view('assetmanagement::asset_consumption.create')
                ->with(compact('assets', 'departments', 'warehouse_options'));
        }
    }

    public function store(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        $this->authorizeConsumptionAction('create');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only('ref_no', 'asset_id', 'quantity', 'reason', 'consumption_date');
            if ($this->hasDepartmentColumnInTransactions()) {
                $input['department'] = $request->input('department');
            }

            $asset = Asset::where('business_id', $business_id)->findOrFail($input['asset_id']);

            // Get total quantity across ALL rows with same asset_code (grouped asset)
            $total_qty = Asset::where('business_id', $business_id)
                ->where('asset_code', $asset->asset_code)
                ->sum('quantity');

            // Get total consumed across ALL rows with same asset_code
            $consumed_qty = AssetTransaction::join('assets', 'asset_transactions.asset_id', '=', 'assets.id')
                ->where('asset_transactions.business_id', $business_id)
                ->where('assets.asset_code', $asset->asset_code)
                ->where('asset_transactions.transaction_type', 'consume')
                ->sum('asset_transactions.quantity');

            $remaining_qty = (float) $total_qty - (float) $consumed_qty;
            $consume_qty = ! empty($input['quantity']) ? $this->commonUtil->num_uf($input['quantity']) : 0;

            if ($consume_qty <= 0 || $consume_qty > $remaining_qty) {
                return redirect()->back()
                    ->with('status', ['success' => false, 'msg' => __('messages.something_went_wrong') . ' (Invalid consume qty. Remaining: ' . $remaining_qty . ')']);
            }

            $input['transaction_type'] = 'consume';
            $input['business_id'] = $business_id;
            $input['created_by'] = request()->session()->get('user.id');
            $input['transaction_datetime'] = ! empty($input['consumption_date']) ?
                $this->commonUtil->uf_date($input['consumption_date']) : now();
            unset($input['consumption_date']);

            if (empty($input['ref_no'])) {
                $ref_count = $this->commonUtil->setAndGetReferenceCount('consumption_code', $business_id);
                $input['ref_no'] = $this->commonUtil->generateReferenceNumber('consumption_code', $ref_count, null, 'CON');
            }

            AssetTransaction::create($input);

            return redirect()
                ->action([\Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class, 'index'])
                ->with('status', ['success' => true, 'msg' => __('lang_v1.success')]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return redirect()->back()
                ->with('status', ['success' => false, 'msg' => __('messages.something_went_wrong')]);
        }
    }


    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        $this->authorizeConsumptionAction('update');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $consumption = AssetTransaction::where('business_id', $business_id)
                ->where('transaction_type', 'consume')
                ->findOrFail($id);

            $assets = Asset::forConsumptionDropdown($business_id);
            if (! isset($assets['assets'][$consumption->asset_id])) {
                $asset = Asset::leftJoin('categories as cat', 'assets.category_id', '=', 'cat.id')
                    ->where('assets.id', $consumption->asset_id)
                    ->select('assets.id', 'assets.name', 'assets.asset_code', 'assets.quantity', 'assets.department', 'cat.name as category_name')
                    ->first();

                if (! empty($asset)) {
                    $consumed_qty = AssetTransaction::where('business_id', $business_id)
                        ->where('asset_id', $asset->id)
                        ->where('transaction_type', 'consume')
                        ->where('id', '!=', $consumption->id)
                        ->sum('quantity');
                    $remaining_qty = (float) $asset->quantity - (float) $consumed_qty;

                    $media = Media::where('model_type', Asset::class)
                        ->where('model_id', $asset->id)
                        ->first();
                    $image_url = ! empty($media->file_name) ? url('uploads/media/' . $media->file_name) : '';

                    $assets['assets'][$asset->id] = $asset->name;
                    $assets['attributes'][$asset->id] = [
                        'data-asset-code' => $asset->asset_code,
                        'data-category' => ! empty($asset->category_name) ? $asset->category_name : '',
                        'data-image-url' => $image_url,
                        'data-remaining-qty' => $remaining_qty,
                        'data-department' => ! empty($asset->department) ? $asset->department : '',
                    ];
                }
            }
            $departments = $this->getDepartmentOptions($business_id);
            $warehouse_options = $this->getWarehouseOptions();

            return view('assetmanagement::asset_consumption.edit')
                ->with(compact('consumption', 'assets', 'departments', 'warehouse_options'));
        }
    }

    public function update(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        $this->authorizeConsumptionAction('update');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only('asset_id', 'quantity', 'reason', 'consumption_date');
            if ($this->hasDepartmentColumnInTransactions()) {
                $input['department'] = $request->input('department');
            }

            $consumption = AssetTransaction::where('business_id', $business_id)
                ->where('transaction_type', 'consume')
                ->findOrFail($id);

            $asset = Asset::where('business_id', $business_id)->findOrFail($input['asset_id']);

            $consumed_qty = AssetTransaction::where('business_id', $business_id)
                ->where('asset_id', $asset->id)
                ->where('transaction_type', 'consume')
                ->where('id', '!=', $consumption->id)
                ->sum('quantity');

            $remaining_qty = (float) $asset->quantity - (float) $consumed_qty;
            $consume_qty = ! empty($input['quantity']) ? $this->commonUtil->num_uf($input['quantity']) : 0;

            if ($consume_qty <= 0 || $consume_qty > $remaining_qty) {
                return redirect()->back()
                    ->with('status', ['success' => false, 'msg' => __('messages.something_went_wrong') . ' (Invalid consume qty)']);
            }

            $input['transaction_datetime'] = ! empty($input['consumption_date']) ?
                $this->commonUtil->uf_date($input['consumption_date']) : $consumption->transaction_datetime;
            unset($input['consumption_date']);

            $consumption->update($input);

            return redirect()
                ->action([\Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class, 'index'])
                ->with('status', ['success' => true, 'msg' => __('lang_v1.success')]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return redirect()->back()
                ->with('status', ['success' => false, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    protected function getDepartmentOptions($business_id)
    {
        if (! Schema::hasColumn('assets', 'department')) {
            return collect([]);
        }

        return Asset::where('business_id', $business_id)
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->select('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department', 'department');
    }

    protected function getWarehouseOptions()
    {
        $options = [];
        for ($i = 1; $i <= 11; $i++) {
            $value = 'wh no ' . $i;
            $options[$value] = $value;
        }

        return $options;
    }

    protected function hasDepartmentColumnInTransactions()
    {
        return Schema::hasColumn('asset_transactions', 'department');
    }

    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');

        $this->authorizeConsumptionAction('delete');

        if (! (auth()->user()->can('superadmin') || ($this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module')))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $consumption = AssetTransaction::where('business_id', $business_id)
                    ->where('transaction_type', 'consume')
                    ->findOrFail($id);
                $consumption->delete();

                return ['success' => true, 'msg' => __('lang_v1.success')];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                return ['success' => false, 'msg' => __('messages.something_went_wrong')];
            }
        }
    }

    protected function authorizeConsumptionAction($action)
    {
        if (! auth()->user()->can('superadmin') && ! auth()->user()->can('asset_consumption.' . $action)) {
            abort(403, 'Unauthorized action.');
        }
    }
}
