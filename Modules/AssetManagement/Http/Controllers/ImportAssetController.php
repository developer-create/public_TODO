<?php

namespace Modules\AssetManagement\Http\Controllers;

use App\BusinessLocation;
use App\Category;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use DB;
use Excel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Schema;
use Modules\AssetManagement\Entities\Asset;
use Modules\AssetManagement\Utils\AssetUtil;

class ImportAssetController extends Controller
{
    protected $moduleUtil;
    protected $commonUtil;
    protected $assetUtil;

    public function __construct(ModuleUtil $moduleUtil, Util $commonUtil, AssetUtil $assetUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->commonUtil = $commonUtil;
        $this->assetUtil  = $assetUtil;
    }

    /**
     * Show import form.
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! auth()->user()->can('asset.create')) {
            abort(403, 'Unauthorized action.');
        }

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module'))) {
            abort(403, 'Unauthorized action.');
        }

        return view('assetmanagement::asset.import');
    }

    /**
     * Process uploaded file.
     */
    public function store(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $user_id     = request()->session()->get('user.id');

        if (! auth()->user()->can('asset.create')) {
            abort(403, 'Unauthorized action.');
        }

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'assetmanagement_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            ini_set('max_execution_time', 0);
            ini_set('memory_limit', -1);

            if (! $request->hasFile('assets_csv')) {
                return redirect()->back()->with('status', ['success' => false, 'msg' => 'Please upload a file.']);
            }

            $parsed_array  = Excel::toArray([], $request->file('assets_csv'));
            // Remove header row
            $imported_data = array_splice($parsed_array[0], 1);

            $asset_settings    = $this->assetUtil->getAssetSettings($business_id);
            $asset_code_prefix = $asset_settings['asset_code_prefix'] ?? null;

            $has_department = Schema::hasColumn('assets', 'department');

            DB::beginTransaction();

            $success_count = 0;
            $error_rows    = [];

            foreach ($imported_data as $key => $row) {
                $row_no = $key + 2; // +2 because header is row 1

                // Skip completely empty rows
                if (empty(array_filter($row, function ($v) { return $v !== null && $v !== ''; }))) {
                    continue;
                }

                try {
                    // ── Column mapping ─────────────────────────────────────────────────
                    // 0  Asset Name (existing asset_code if selecting existing, or new name)
                    // 1  Quantity
                    // 2  Category Name
                    // 3  Location Name
                    // 4  Purchase Date (YYYY-MM-DD or MM/DD/YYYY)
                    // 5  Unit Price
                    // 6  Purchase Type  (owned / rented / leased)
                    // 7  Model No
                    // 8  Serial No
                    // 9  GST
                    // 10 Warehouse
                    // 11 Store Name
                    // 12 Department
                    // 13 Description
                    // 14 Is Allocatable (1 or 0)
                    // 15 Depreciation
                    // ───────────────────────────────────────────────────────────────────

                    $asset_name_or_code = trim($row[0] ?? '');
                    if (empty($asset_name_or_code)) {
                        $error_rows[] = "Row $row_no: Asset Name is required.";
                        continue;
                    }

                    $quantity = isset($row[1]) ? $this->commonUtil->num_uf(trim($row[1])) : 1;
                    if ($quantity <= 0) {
                        $quantity = 1;
                    }

                    // ── Resolve Category ──────────────────────────────────────────────
                    $category_id = null;
                    if (! empty(trim($row[2] ?? ''))) {
                        $cat_name = trim($row[2]);
                        $cat = Category::where('business_id', $business_id)
                            ->where('category_type', 'asset')
                            ->where('name', $cat_name)
                            ->first();
                        if (empty($cat)) {
                            $cat = Category::create([
                                'business_id'   => $business_id,
                                'name'          => $cat_name,
                                'category_type' => 'asset',
                                'parent_id'     => 0,
                                'created_by'    => $user_id,
                            ]);
                        }
                        $category_id = $cat->id;
                    }

                    // ── Resolve Location ──────────────────────────────────────────────
                    $location_id = null;
                    if (! empty(trim($row[3] ?? ''))) {
                        $loc = BusinessLocation::where('business_id', $business_id)
                            ->where('name', trim($row[3]))
                            ->first();
                        if ($loc) {
                            $location_id = $loc->id;
                        }
                    }

                    // ── Purchase Date ─────────────────────────────────────────────────
                    $purchase_date = null;
                    if (! empty(trim($row[4] ?? ''))) {
                        try {
                            $purchase_date = \Carbon::parse(trim($row[4]))->format('Y-m-d');
                        } catch (\Exception $ignored) {}
                    }

                    $unit_price    = isset($row[5]) ? $this->commonUtil->num_uf(trim($row[5])) : 0;
                    $purchase_type = trim($row[6] ?? '');
                    if (! in_array($purchase_type, ['owned', 'rented', 'leased'])) {
                        $purchase_type = 'owned';
                    }
                    $model         = trim($row[7] ?? '');
                    $serial_no     = trim($row[8] ?? '');
                    $gst           = trim($row[9] ?? '');
                    $warehouse     = trim($row[10] ?? '');
                    $store_name    = trim($row[11] ?? '');
                    $department    = trim($row[12] ?? '');
                    $description   = trim($row[13] ?? '');
                    $is_allocatable = isset($row[14]) && trim($row[14]) == '1' ? 1 : 0;
                    $depreciation  = isset($row[15]) ? $this->commonUtil->num_uf(trim($row[15])) : null;

                    // ── Check if existing asset (by asset_code or name) ───────────────
                    // First try exact asset_code match
                    $existing = Asset::where('business_id', $business_id)
                        ->where('asset_code', $asset_name_or_code)
                        ->first();

                    // If not found by code, try by name
                    if (! $existing) {
                        $existing = Asset::where('business_id', $business_id)
                            ->where('name', $asset_name_or_code)
                            ->first();
                    }

                    if ($existing) {
                        // ── EXISTING ASSET: add quantity to existing record ────────────
                        $existing->quantity += $quantity;
                        $existing->save();
                    } else {
                        // ── NEW ASSET: create with auto-generated code ─────────────────
                        $ref_count   = $this->commonUtil->setAndGetReferenceCount('asset_code', $business_id);
                        $asset_code  = $this->commonUtil->generateReferenceNumber('asset_code', $ref_count, null, $asset_code_prefix);

                        $new_asset = [
                            'business_id'    => $business_id,
                            'created_by'     => $user_id,
                            'asset_code'     => $asset_code,
                            'name'           => $asset_name_or_code,
                            'quantity'       => $quantity,
                            'category_id'    => $category_id,
                            'location_id'    => $location_id,
                            'purchase_date'  => $purchase_date,
                            'unit_price'     => $unit_price,
                            'purchase_type'  => $purchase_type,
                            'model'          => $model ?: null,
                            'serial_no'      => $serial_no ?: null,
                            'gst'            => $gst ?: null,
                            'warehouse'      => $warehouse ?: null,
                            'store_name'     => $store_name ?: null,
                            'description'    => $description ?: null,
                            'is_allocatable' => $is_allocatable,
                            'depreciation'   => $depreciation,
                        ];

                        if ($has_department) {
                            $new_asset['department'] = $department ?: null;
                        }

                        Asset::create($new_asset);
                    }

                    $success_count++;
                } catch (\Exception $rowException) {
                    $error_rows[] = "Row $row_no: " . $rowException->getMessage();
                }
            }

            DB::commit();

            $msg = "$success_count asset(s) imported successfully.";
            if (! empty($error_rows)) {
                $msg .= ' Errors: ' . implode(' | ', $error_rows);
            }

            return redirect()
                ->action([\Modules\AssetManagement\Http\Controllers\AssetController::class, 'index'])
                ->with('status', ['success' => true, 'msg' => $msg]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('ImportAssetController@store: File:'.$e->getFile().' Line:'.$e->getLine().' Msg:'.$e->getMessage());

            return redirect()->back()->with('status', ['success' => false, 'msg' => $e->getMessage()]);
        }
    }

    public function downloadTemplate()
    {
        if (! auth()->user()->can('asset.create')) {
            abort(403, 'Unauthorized action.');
        }

        $file_name = 'import_asset_template.csv';
        $paths = [
            public_path('files/' . $file_name),
            base_path('public/files/' . $file_name),
        ];

        foreach ($paths as $path) {
            if (file_exists($path) && is_file($path)) {
                return response()->download($path, $file_name, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                ]);
            }
        }

        $headers = [
            'Asset Name / Asset Code',
            'Quantity',
            'Category',
            'Location',
            'Purchase Date (YYYY-MM-DD)',
            'Unit Price',
            'Purchase Type (owned/rented/leased)',
            'Model No',
            'Serial No',
            'GST',
            'Warehouse',
            'Store Name',
            'Department',
            'Description',
            'Is Allocatable (1/0)',
            'Depreciation',
        ];

        $sample_row = [
            'Sample Asset',
            '1',
            'IT Equipments',
            'Main Branch',
            date('Y-m-d'),
            '1000',
            'owned',
            'Model-X',
            'SN-001',
            '18%',
            'WH 1',
            'Store A',
            'Operations',
            'Sample description',
            '1',
            '0',
        ];

        $csv = implode(',', array_map(function ($value) {
            return '"' . str_replace('"', '""', (string) $value) . '"';
        }, $headers)) . "\n";

        $csv .= implode(',', array_map(function ($value) {
            return '"' . str_replace('"', '""', (string) $value) . '"';
        }, $sample_row)) . "\n";

        return Response::make($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $file_name . '"',
        ]);
    }
}
