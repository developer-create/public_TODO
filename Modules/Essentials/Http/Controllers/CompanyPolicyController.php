<?php

namespace Modules\Essentials\Http\Controllers;

use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\CompanyPolicy;
use Yajra\DataTables\Facades\DataTables;

class CompanyPolicyController extends Controller
{
    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param  ModuleUtil  $moduleUtil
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
    public function index(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $policies = CompanyPolicy::where('essentials_company_policies.business_id', $business_id)
                ->join('users', 'essentials_company_policies.uploaded_by', '=', 'users.id')
                ->select(
                    'essentials_company_policies.id',
                    'essentials_company_policies.name',
                    'essentials_company_policies.description',
                    'essentials_company_policies.file_name',
                    'essentials_company_policies.created_at',
                    'users.first_name',
                    'users.last_name'
                );

            return DataTables::of($policies)
                ->editColumn('created_at', function ($row) {
                    return $this->moduleUtil->format_date($row->created_at);
                })
                ->editColumn('uploaded_by', function ($row) {
                    return $row->first_name . ' ' . $row->last_name;
                })
                ->addColumn('action', function ($row) {
                    $html = '<a href="#" data-href="' . route('company-policies.show', [$row->id]) . '" data-container="#policy_modal" class="btn-modal btn btn-xs btn-info"><i class="fas fa-eye"></i> ' . __('essentials::lang.view') . '</a> &nbsp;
                    <a href="#" data-href="' . route('company-policies.edit', [$row->id]) . '" data-container="#policy_modal" class="btn-modal btn btn-xs btn-primary"><i class="fas fa-edit"></i> ' . __('messages.edit') . '</a> &nbsp;
                    <a href="' . route('company-policies.download', [$row->id]) . '" class="btn btn-success btn-xs"><i class="fas fa-download"></i> ' . __('essentials::lang.download') . '</a> &nbsp;
                    <button data-href="' . route('company-policies.destroy', [$row->id]) . '" class="btn btn-danger btn-xs delete_policy"><i class="fas fa-trash"></i> ' . __('messages.delete') . '</button>';
                    return $html;
                })
                ->removeColumn('id')
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('essentials::company_policy.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return view('essentials::company_policy.create_modal');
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
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! $is_admin) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['name', 'description']);
            $input['business_id'] = $business_id;
            $input['uploaded_by'] = auth()->id();

            // Handle file upload
            if ($request->hasFile('policy_file')) {
                $file = $request->file('policy_file');
                $filename = time() . '_' . $file->getClientOriginalName();
                
                // Store file
                $path = $file->storeAs('company_policies/' . $business_id, $filename, 'public');
                
                $input['file_path'] = $path;
                $input['file_name'] = $file->getClientOriginalName();
                $input['file_type'] = $file->getClientMimeType();
            }

            CompanyPolicy::create($input);

            $output = ['success' => true, 'msg' => __('lang_v1.added_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $policy = CompanyPolicy::where('business_id', $business_id)->findOrFail($id);
        
        return view('essentials::company_policy.show_modal')->with(compact('policy'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! $is_admin) {
            abort(403, 'Unauthorized action.');
        }

        $policy = CompanyPolicy::where('business_id', $business_id)->findOrFail($id);

        return view('essentials::company_policy.edit_modal')->with(compact('policy'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        try {
            $business_id = $request->session()->get('user.business_id');
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

            if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! $is_admin) {
                abort(403, 'Unauthorized action.');
            }

            $policy = CompanyPolicy::where('business_id', $business_id)->findOrFail($id);

            $input = $request->only(['name', 'description']);

            // Handle file upload
            if ($request->hasFile('policy_file')) {
                // Delete old file if exists
                if ($policy->file_path && \Storage::disk('public')->exists($policy->file_path)) {
                    \Storage::disk('public')->delete($policy->file_path);
                }

                $file = $request->file('policy_file');
                $filename = time() . '_' . $file->getClientOriginalName();
                
                // Store file
                $path = $file->storeAs('company_policies/' . $business_id, $filename, 'public');
                
                $input['file_path'] = $path;
                $input['file_name'] = $file->getClientOriginalName();
                $input['file_type'] = $file->getClientMimeType();
            }

            $policy->update($input);

            $output = ['success' => true, 'msg' => __('lang_v1.updated_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    /**
     * Download a policy file.
     *
     * @param  int  $id
     * @return Response
     */
    public function download($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $policy = CompanyPolicy::where('business_id', $business_id)->findOrFail($id);

        if ($policy->file_path && \Storage::disk('public')->exists($policy->file_path)) {
            return \Storage::disk('public')->download($policy->file_path, $policy->file_name);
        }

        abort(404, 'File not found');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        try {
            $business_id = request()->session()->get('user.business_id');
            $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

            if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! $is_admin) {
                abort(403, 'Unauthorized action.');
            }

            $policy = CompanyPolicy::where('business_id', $business_id)->findOrFail($id);

            // Delete file if exists
            if ($policy->file_path && \Storage::disk('public')->exists($policy->file_path)) {
                \Storage::disk('public')->delete($policy->file_path);
            }

            $policy->delete();

            $output = ['success' => true, 'msg' => __('lang_v1.deleted_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }
}
