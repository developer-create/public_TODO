<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\Category;
use App\User;
use App\Utils\ModuleUtil;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Yajra\DataTables\Facades\DataTables;
use App\Events\UserCreatedOrModified;

class ManageUserController extends Controller
{
    /**
     * Constructor
     *
     * @param  Util  $commonUtil
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (! auth()->user()->can('user.view') && ! auth()->user()->can('user.create')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
        //    dd([]);
            $business_id = request()->session()->get('user.business_id');
            $user_id = request()->session()->get('user.id');

            // Join with categories to get department name (designation)
            $users = User::where('users.business_id', $business_id)
                        ->user()
                        ->where('is_cmmsn_agnt', 0)
                        ->leftJoin('categories as dept', 'users.essentials_department_id', '=', 'dept.id')
                        ->select([
                            'users.id',
                            'users.username',
                            DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as full_name"),
                            DB::raw("(SELECT SUBSTRING_INDEX(r.name, '#', 1) FROM model_has_roles mhr INNER JOIN roles r ON r.id = mhr.role_id WHERE mhr.model_id = users.id AND mhr.model_type = 'App\\\\User' LIMIT 1) as role"),
                            DB::raw("COALESCE(dept.name, '') as designation"),
                            'users.email',
                            'users.contact_number',
                            'users.allow_login',
                        ]);

            // Apply location-based filtering for sub-admins
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            
            // Exclude admin users for subadmins
            if ($user_role_id == 14) {
                // ModuleUtil extends Util, so it has access to getAdminUserIds
                $util = new \App\Utils\Util();
                $admin_user_ids = $util->getAdminUserIds($business_id);
                $users->whereNotIn('users.id', $admin_user_ids);
            }
            
            if ($currentUser && !$currentUser->can('access_all_locations')) {
                // Get permitted locations for the current user
                $permitted_locations = $currentUser->permitted_locations();
                
                if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                    // Filter users to only show those from permitted locations
                    $users->whereIn('location_id', $permitted_locations);
                }
            }

            if (!empty(request()->input('status'))) {
                $users->where('users.status', request()->input('status'));
            }

            if (!empty(request()->input('department_id'))) {
                $users->where('users.essentials_department_id', request()->input('department_id'));
            }

            return Datatables::of($users)
                ->editColumn('username', '{{$username}} @if(empty($allow_login)) <span class="label bg-gray">@lang("lang_v1.login_not_allowed")</span>@endif')
                ->editColumn('role', '{{ $role ?? "" }}')
                ->addColumn(
                    'action',
                    '@can("user.update")
                        <a href="{{action(\'App\Http\Controllers\ManageUserController@edit\', [$id])}}" class="btn btn-xs btn-primary"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</a>
                        &nbsp;
                    @endcan
                    @can("user.view")
                    <a href="{{action(\'App\Http\Controllers\ManageUserController@show\', [$id])}}" class="btn btn-xs btn-info"><i class="fa fa-eye"></i> @lang("messages.view")</a>
                    &nbsp;
                    @endcan
                    @can("user.delete")
                        <button data-href="{{action(\'App\Http\Controllers\ManageUserController@destroy\', [$id])}}" class="btn btn-xs btn-danger delete_user_button"><i class="glyphicon glyphicon-trash"></i> @lang("messages.delete")</button>
                    @endcan'
                )
                ->filterColumn('full_name', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->filterColumn('email', function ($query, $keyword) {
                    $query->where('users.email', 'like', "%{$keyword}%");
                })
                ->filterColumn('username', function ($query, $keyword) {
                    $query->where('users.username', 'like', "%{$keyword}%");
                })
                ->filterColumn('designation', function ($query, $keyword) {
                    $query->where('dept.name', 'like', "%{$keyword}%");
                })
                ->filterColumn('contact_number', function ($query, $keyword) {
                    $query->where('users.contact_number', 'like', "%{$keyword}%");
                })
                ->removeColumn('id')
                ->rawColumns(['action', 'username'])
                ->make(true);
        }

        $business_id = request()->session()->get('user.business_id');
        $departments = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->pluck('name', 'id');

        return view('manage_user.index', compact('departments'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (! auth()->user()->can('user.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        //Check if subscribed or not, then check for users quota
        if (! $this->moduleUtil->isSubscribed($business_id)) {
            return $this->moduleUtil->expiredResponse();
        } elseif (! $this->moduleUtil->isQuotaAvailable('users', $business_id)) {
            return $this->moduleUtil->quotaExpiredResponse('users', $business_id, action([\App\Http\Controllers\ManageUserController::class, 'index']));
        }

        $roles = $this->getRolesArray($business_id);
        $username_ext = $this->moduleUtil->getUsernameExtension();
        $locations = BusinessLocation::where('business_id', $business_id)
                                    ->Active()
                                    ->get();
        
        //Get user form part from modules
        $form_partials = $this->moduleUtil->getModuleData('moduleViewPartials', ['view' => 'manage_user.create']);

        $module_user_permissions = $this->getModuleUserPermissionOptions();
        $employment_types = $this->getEmploymentTypeOptions();

        return view('manage_user.create')
                ->with(compact('roles', 'username_ext', 'locations', 'form_partials', 'module_user_permissions', 'employment_types'));
    }

    /**
     * Standard employment type dropdown options.
     */
    protected function getEmploymentTypeOptions(): array
    {
        return [
            'Office' => 'Office',
            'Work From Home (WFH)' => 'Work From Home (WFH)',
            'Freelancer (FRL)' => 'Freelancer (FRL)',
            'Remote (REM)' => 'Remote (REM)',
        ];
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
     //   dd($request->all());
        if (! auth()->user()->can('user.create')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = request()->session()->get('user.business_id');

            // Create missing location.* permissions before user create (prevents location.12 errors)
            $this->syncLocationPermissionsForBusiness($business_id);

            $request->validate([
                'role' => 'required|exists:roles,id',
            ]);

            if (! empty($request->input('dob'))) {
                $request['dob'] = $this->moduleUtil->uf_date($request->input('dob'));
            }

            if (! empty($request->input('joining_date'))) {
                $request['joining_date'] = $this->moduleUtil->uf_date($request->input('joining_date'));
            }

            if (! empty($request->input('leaving_date'))) {
                $request['leaving_date'] = $this->moduleUtil->uf_date($request->input('leaving_date'));
            }

            $request['cmmsn_percent'] = ! empty($request->input('cmmsn_percent')) ? $this->moduleUtil->num_uf($request->input('cmmsn_percent')) : 0;

            $request['max_sales_discount_percent'] = ! is_null($request->input('max_sales_discount_percent')) ? $this->moduleUtil->num_uf($request->input('max_sales_discount_percent')) : null;

            $user = $this->moduleUtil->createUser($request);
            
            
            $location_permissions = $request->input('location_permissions');
            if (!empty($location_permissions)) {
            // Extract the number after "location."
            $location_id = (int) str_replace('location.', '', $location_permissions[0]);
            $user->location_id = $location_id;
            }
            $user->roleId = $request->input('role'); // or 'role' if that's the input name
            $user->employment_type = $request->input('employment_type') ?: 'Office';
            $user->save();
            
            $this->syncModuleUserPermissions($user, $request->input('module_permissions', []));

            // Upload documents
            $document_types = ['resume', 'id_proof_document', 'address_proof_document', 'photo_document', 'nda_document', 'other_docs'];
            foreach ($document_types as $doc_type) {
                if ($request->hasFile($doc_type)) {
                    // Delete existing document of this type
                    $existing_media = $user->allMedia()->where('model_media_type', $doc_type)->first();
                    if ($existing_media) {
                        $existing_media->delete();
                    }
                    // Upload new document - use false for is_single to allow multiple documents
                    $file = $request->file($doc_type);
                    $uploaded_file = \App\Media::uploadFile($file);
                    if ($uploaded_file) {
                        $media_obj = new \App\Media([
                            'file_name' => $uploaded_file,
                            'business_id' => $business_id,
                            'uploaded_by' => auth()->user()->id,
                            'model_media_type' => $doc_type,
                        ]);
                        $user->allMedia()->save($media_obj);
                    }
                }
            }
            
            event(new UserCreatedOrModified($user, 'added'));

            $output = ['success' => 1,
                'msg' => __('user.user_added'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect('users')->with('status', $output);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        if (! auth()->user()->can('user.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        $user = User::where('business_id', $business_id)
                    ->with(['contactAccess', 'allMedia'])
                    ->find($id);

        //Get user view part from modules
        $view_partials = $this->moduleUtil->getModuleData('moduleViewPartials', ['view' => 'manage_user.show', 'user' => $user]);

        $users = User::forDropdown($business_id, false);

        $activities = Activity::forSubject($user)
           ->with(['causer', 'subject'])
           ->latest()
           ->get();

        return view('manage_user.show')->with(compact('user', 'view_partials', 'users', 'activities'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('user.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $user = User::where('business_id', $business_id)
                    ->with(['contactAccess', 'allMedia'])
                    ->findOrFail($id);

        $roles = $this->getRolesArray($business_id);

        $contact_access = $user->contactAccess->pluck('name', 'id')->toArray();

        if ($user->status == 'active') {
            $is_checked_checkbox = true;
        } else {
            $is_checked_checkbox = false;
        }

        $locations = BusinessLocation::where('business_id', $business_id)
                                    ->active()
                                    ->get();

        $permitted_locations = $user->permitted_locations();
        //echo "<pre>";print_r($permitted_locations);die;
        $username_ext = $this->moduleUtil->getUsernameExtension();

        //Get user form part from modules
        $form_partials = $this->moduleUtil->getModuleData('moduleViewPartials', ['view' => 'manage_user.edit', 'user' => $user]);
        $module_user_permissions = $this->getModuleUserPermissionOptions();
        $user_module_permissions = $user->getDirectPermissions()->pluck('name')->toArray();
        $employment_types = $this->getEmploymentTypeOptions();
        $employee_exit = \DB::table('employee_exits')
            ->where('business_id', $business_id)
            ->where('user_id', $user->id)
            ->first();
        $employee_rejoining = \DB::table('employee_rejoinings')
            ->where('business_id', $business_id)
            ->where('user_id', $user->id)
            ->first();

        return view('manage_user.edit')
                ->with(compact('roles', 'user', 'contact_access', 'is_checked_checkbox', 'locations', 'permitted_locations', 'form_partials', 'username_ext', 'module_user_permissions', 'user_module_permissions', 'employment_types', 'employee_exit', 'employee_rejoining'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //Disable in demo
        $notAllowed = $this->moduleUtil->notAllowedInDemo();
        if (! empty($notAllowed)) {
            return $notAllowed;
        }
        
        if (! auth()->user()->can('user.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $request->validate([
                'role' => 'required|exists:roles,id',
            ]);

            $user_data = $request->only(['surname', 'first_name', 'last_name', 'email', 'selected_contacts', 'marital_status',
                'blood_group', 'contact_number', 'fb_link', 'twitter_link', 'social_media_1',
                'social_media_2', 'permanent_address', 'current_address',
                'guardian_name', 'custom_field_1', 'custom_field_2',
                'custom_field_3', 'custom_field_4', 'id_proof_name', 'id_proof_number', 'cmmsn_percent', 'gender', 'max_sales_discount_percent', 'family_number', 'alt_number', 'is_enable_service_staff_pin']);

            $user_data['status'] = ! empty($request->input('is_active')) ? 'active' : 'inactive';

            $user_data['is_enable_service_staff_pin'] = ! empty($request->input('is_enable_service_staff_pin')) ? true : false;

            $business_id = request()->session()->get('user.business_id');

            if (! isset($user_data['selected_contacts'])) {
                $user_data['selected_contacts'] = 0;
            }

            if (empty($request->input('allow_login'))) {
                $user_data['username'] = null;
                $user_data['password'] = null;
                $user_data['allow_login'] = 0;
                $user_data['status'] = 'inactive';
            } else {
                $user_data['allow_login'] = 1;
            }

            if (! empty($request->input('password'))) {
                $user_data['password'] = $user_data['allow_login'] == 1 ? Hash::make($request->input('password')) : null;
            }


            if (! empty($request->input('service_staff_pin'))) {
                $user_data['service_staff_pin'] = $request->input('service_staff_pin');
            }
            

            //Sales commission percentage
            $user_data['cmmsn_percent'] = ! empty($user_data['cmmsn_percent']) ? $this->moduleUtil->num_uf($user_data['cmmsn_percent']) : 0;

            $max_discount = array_key_exists('max_sales_discount_percent', $user_data)
                ? $user_data['max_sales_discount_percent']
                : $request->input('max_sales_discount_percent');
            $user_data['max_sales_discount_percent'] = ! is_null($max_discount) && $max_discount !== ''
                ? $this->moduleUtil->num_uf($max_discount)
                : null;

            if (! empty($request->input('dob'))) {
                $user_data['dob'] = $this->moduleUtil->uf_date($request->input('dob'));
            }

            if ($request->has('joining_date')) {
                $user_data['joining_date'] = ! empty($request->input('joining_date')) ? $this->moduleUtil->uf_date($request->input('joining_date')) : null;
            }

            if ($request->has('leaving_date')) {
                $user_data['leaving_date'] = ! empty($request->input('leaving_date')) ? $this->moduleUtil->uf_date($request->input('leaving_date')) : null;
            }

            if (! empty($request->input('bank_details'))) {
                $user_data['bank_details'] = json_encode($request->input('bank_details'));
            }

            DB::beginTransaction();

            if ($user_data['allow_login'] && $request->has('username')) {
                $user_data['username'] = $request->input('username');
                $ref_count = $this->moduleUtil->setAndGetReferenceCount('username');
                if (blank($user_data['username'])) {
                    $user_data['username'] = $this->moduleUtil->generateReferenceNumber('username', $ref_count);
                }

                $username_ext = $this->moduleUtil->getUsernameExtension();
                if (! empty($username_ext)) {
                    $user_data['username'] .= $username_ext;
                }
            }

            $user = User::where('business_id', $business_id)
                          ->findOrFail($id);

            $user_before = $user->replicate();

            $user->update($user_data);
            $role_id = $request->input('role');
            $user_role = $user->roles->first();
            $previous_role = ! empty($user_role->id) ? $user_role->id : 0;
            if ($previous_role != $role_id) {
                $is_admin = $this->moduleUtil->is_admin($user);
                $all_admins = $this->getAdmins();
                //If only one admin then can not change role
                if ($is_admin && count($all_admins) <= 1) {
                    throw new \Exception(__('lang_v1.cannot_change_role'));
                }
                if (! empty($previous_role)) {
                    $user->removeRole($user_role->name);
                }

                $role = Role::findOrFail($role_id);
                $user->assignRole($role->name);
            }

            // Keep DB roleId and employment_type columns in sync.
            $user->roleId = (int) $role_id;
            $user->employment_type = $request->input('employment_type') ?: 'Office';
            $user->save();
            //Grant Location permissions
            $this->moduleUtil->giveLocationPermissions($user, $request);

            //Assign selected contacts
            if ($user_data['selected_contacts'] == 1) {
                $contact_ids = $request->get('selected_contact_ids');
            } else {
                $contact_ids = [];
            }
            $user->contactAccess()->sync($contact_ids);
            \Log::info('Location_id after contactAccess sync: ', ['user_id' => $user->id, 'location_id' => $user->location_id]);

            //Upload documents
            $document_types = ['resume', 'id_proof_document', 'address_proof_document', 'photo_document', 'nda_document', 'other_docs'];
            foreach ($document_types as $doc_type) {
                if ($request->hasFile($doc_type)) {
                    // Delete existing document of this type
                    $existing_media = $user->allMedia()->where('model_media_type', $doc_type)->first();
                    if ($existing_media) {
                        $existing_media->delete();
                    }
                    // Upload new document - use false for is_single to allow multiple documents
                    $file = $request->file($doc_type);
                    $uploaded_file = \App\Media::uploadFile($file);
                    if ($uploaded_file) {
                        $media_obj = new \App\Media([
                            'file_name' => $uploaded_file,
                            'business_id' => $business_id,
                            'uploaded_by' => auth()->user()->id,
                            'model_media_type' => $doc_type,
                        ]);
                        $user->allMedia()->save($media_obj);
                    }
                }
            }

            //Update module fields for user
            $this->moduleUtil->getModuleData('afterModelSaved', ['event' => 'user_saved', 'model_instance' => $user]);
            \Log::info('Location_id after getModuleData: ', ['user_id' => $user->id, 'location_id' => $user->location_id]);

            //Update location_id if location_permissions is provided (moved after getModuleData to prevent overwrite)
            $location_permissions = $request->input('location_permissions');
            \Log::info('Location permissions received: ', ['location_permissions' => $location_permissions]);
            
            if (!empty($location_permissions)) {
                // Extract the number after "location."
                $location_id = (int) str_replace('location.', '', $location_permissions[0]);
                \Log::info('Extracted location_id: ', ['location_id' => $location_id, 'user_id' => $user->id]);
                
                // Log current location_id before update
                \Log::info('Current location_id before update: ', ['current_location_id' => $user->location_id, 'user_id' => $user->id]);
                
                $user->location_id = $location_id;
                $save_result = $user->save();
                
                \Log::info('User location_id save result: ', [
                    'user_id' => $user->id, 
                    'location_id' => $location_id, 
                    'save_result' => $save_result,
                    'updated_location_id' => $user->location_id
                ]);
                
                // Verify the update by refetching from database
                $user->refresh();
                \Log::info('Location_id after refresh from database: ', [
                    'user_id' => $user->id,
                    'location_id_from_db' => $user->location_id
                ]);
            } else {
                \Log::info('No location_permissions provided for user: ', ['user_id' => $user->id]);
            }

            $this->saveEmployeeExitAndRejoining($request, $user, (int) $business_id);

            $user->refresh();
            $this->moduleUtil->activityLog($user, 'edited', $user_before, ['name' => $user->user_full_name]);
            \Log::info('Location_id after activityLog: ', ['user_id' => $user->id, 'location_id' => $user->location_id]);
           
            event(new UserCreatedOrModified($user, 'updated'));
            \Log::info('Location_id after UserCreatedOrModified event: ', ['user_id' => $user->id, 'location_id' => $user->location_id]);
            
            // Final check of location_id before commit
            $user->refresh();
            \Log::info('Final location_id check before commit: ', [
                'user_id' => $user->id,
                'final_location_id' => $user->location_id
            ]);
            
            $this->syncModuleUserPermissions($user, $request->input('module_permissions', []));
            
            $output = ['success' => 1,
                'msg' => __('user.user_update_success'),
            ];

            DB::commit();
            
            // Final check after commit
            $user->refresh();
            \Log::info('Final location_id check after commit: ', [
                'user_id' => $user->id,
                'final_location_id_after_commit' => $user->location_id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect('users')->with('status', $output);
    }

    private function getAdmins()
    {
        $business_id = request()->session()->get('user.business_id');
        $admins = User::role('Admin#'.$business_id)->get();

        return $admins;
    }

    private function getModuleUserPermissionOptions(): array
    {
        return [
            'recruitment.dashboard' => 'Recruitment Module - Dashboard',
            'job_opening.view' => 'Recruitment Module - View Job Openings',
            'job_opening.create' => 'Recruitment Module - Create Job Openings',
            'job_opening.update' => 'Recruitment Module - Edit Job Openings',
            'job_opening.delete' => 'Recruitment Module - Delete Job Openings',
            'candidate.view' => 'Recruitment Module - View Candidates',
            'candidate.create' => 'Recruitment Module - Add Candidates',
            'candidate.update' => 'Recruitment Module - Edit Candidates',
            'candidate.delete' => 'Recruitment Module - Delete Candidates',
            'interview.view' => 'Recruitment Module - View Interviews',
            'interview.create' => 'Recruitment Module - Schedule Interviews',
            'interview.update' => 'Recruitment Module - Edit Interviews',
            'interview.delete' => 'Recruitment Module - Delete Interviews',
            'certificate_of_analysis.view_all' => 'Certificate Of Analysis - View All',
            'certificate_of_analysis.view_own' => 'Certificate Of Analysis - View Own Created',
            'certificate_of_analysis.create' => 'Certificate Of Analysis - Add',
            'certificate_of_analysis.edit_all' => 'Certificate Of Analysis - Edit All',
            'certificate_of_analysis.edit_own' => 'Certificate Of Analysis - Edit Own Created',
            'certificate_of_analysis.delete_all' => 'Certificate Of Analysis - Delete All',
            'certificate_of_analysis.delete_own' => 'Certificate Of Analysis - Delete Own Created',
            'research_paper_review.view_all' => 'Research Paper Review - View All',
            'research_paper_review.view_own' => 'Research Paper Review - View Own Created',
            'research_paper_review.create' => 'Research Paper Review - Add',
            'research_paper_review.edit_all' => 'Research Paper Review - Edit All',
            'research_paper_review.edit_own' => 'Research Paper Review - Edit Own Created',
            'research_paper_review.delete_all' => 'Research Paper Review - Delete All',
            'research_paper_review.delete_own' => 'Research Paper Review - Delete Own Created',
        ];
    }

    /**
     * Ensure all location permissions exist in DB + clear Spatie cache.
     */
    private function syncLocationPermissionsForBusiness($business_id): void
    {
        Permission::firstOrCreate(
            ['name' => 'access_all_locations', 'guard_name' => 'web'],
            ['name' => 'access_all_locations', 'guard_name' => 'web']
        );

        $location_ids = BusinessLocation::where('business_id', $business_id)->pluck('id');
        foreach ($location_ids as $location_id) {
            Permission::firstOrCreate(
                ['name' => 'location.'.$location_id, 'guard_name' => 'web'],
                ['name' => 'location.'.$location_id, 'guard_name' => 'web']
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function syncModuleUserPermissions(User $user, array $selected_permissions = []): void
    {
        $allowed = array_keys($this->getModuleUserPermissionOptions());
        $selected = array_values(array_intersect($allowed, $selected_permissions));

        foreach ($allowed as $permission_name) {
            Permission::firstOrCreate(
                ['name' => $permission_name, 'guard_name' => 'web'],
                ['name' => $permission_name, 'guard_name' => 'web']
            );
        }

        foreach ($allowed as $permission_name) {
            if (in_array($permission_name, $selected, true)) {
                if (! $user->hasDirectPermission($permission_name)) {
                    $user->givePermissionTo($permission_name);
                }
            } elseif ($user->hasDirectPermission($permission_name)) {
                $user->revokePermissionTo($permission_name);
            }
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //Disable in demo
        $notAllowed = $this->moduleUtil->notAllowedInDemo();
        if (! empty($notAllowed)) {
            return $notAllowed;
        }

        if (! auth()->user()->can('user.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                $user = User::where('business_id', $business_id)
                    ->findOrFail($id);

                $this->moduleUtil->activityLog($user, 'deleted', null, ['name' => $user->user_full_name, 'id' => $user->id]);

                $user->delete();
                event(new UserCreatedOrModified($user, 'deleted'));

                $output = ['success' => true,
                    'msg' => __('user.user_delete_success'),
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

    /**
     * Retrives roles array (Hides admin role from non admin users)
     *
     * @param  int  $business_id
     * @return array $roles
     */
    private function getRolesArray($business_id)
    {
        $roles_array = Role::where('business_id', $business_id)->get()->pluck('name', 'id');
        $roles = [];

        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        foreach ($roles_array as $key => $value) {
            if (! $is_admin && $value == 'Admin#'.$business_id) {
                continue;
            }
            $roles[$key] = str_replace('#'.$business_id, '', $value);
        }

        return $roles;
    }

    /**
     * Signes in from user id
     *
     * @param  int  $id
     */
    public function signInAsUser($id)
    {
        if (! auth()->user()->can('superadmin') && empty(session('previous_user_id'))) {
            abort(403, 'Unauthorized action.');
        }

        $user_id = auth()->user()->id;
        $username = auth()->user()->username;
        session()->flush();

        if (request()->has('save_current')) {
            session(['previous_user_id' => $user_id, 'previous_username' => $username]);
        }

        Auth::loginUsingId($id);

        return redirect()->route('home');
    }

    private function syncMdrUserPermission(User $user, bool $enabled): void
    {
        $this->syncDirectUserPermission($user, 'management_daily_report.access', $enabled);
    }

    private function syncFormulationUserPermission(User $user, bool $enabled): void
    {
        $this->syncDirectUserPermission($user, 'formulation.access', $enabled);
    }

    private function syncEmployeeReportUserPermission(User $user, bool $enabled): void
    {
        $this->syncDirectUserPermission($user, 'employee_report.access', $enabled);
    }

    private function syncDirectUserPermission(User $user, string $permission_name, bool $enabled): void
    {
        $this->ensurePermissionExists($permission_name);

        if ($enabled) {
            if (! $user->hasDirectPermission($permission_name)) {
                $user->givePermissionTo($permission_name);
            }
        } else {
            if ($user->hasDirectPermission($permission_name)) {
                $user->revokePermissionTo($permission_name);
            }
        }
    }

    private function ensurePermissionExists(string $permission_name): void
    {
        Permission::firstOrCreate(
            ['name' => $permission_name, 'guard_name' => 'web'],
            ['name' => $permission_name, 'guard_name' => 'web']
        );
    }

    private function saveEmployeeExitAndRejoining(Request $request, User $user, int $business_id): void
    {
        $auth_id = auth()->id();

        if ($request->has('exit') || $request->hasFile('exit_resignation_letter') || $request->hasFile('exit_documents')) {
            $exitInput = $request->input('exit', []);
            $existingExit = \DB::table('employee_exits')
                ->where('business_id', $business_id)
                ->where('user_id', $user->id)
                ->first();

            $exitUploadDir = public_path('uploads/employee_exit');
            if (! is_dir($exitUploadDir)) {
                @mkdir($exitUploadDir, 0755, true);
            }

            $resignationLetterPath = $existingExit->resignation_letter_path ?? null;
            if ($request->hasFile('exit_resignation_letter')) {
                $file = $request->file('exit_resignation_letter');
                $filename = 'resignation_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($exitUploadDir, $filename);
                $resignationLetterPath = $filename;
            }

            $existingDocs = $existingExit && ! empty($existingExit->exit_documents)
                ? (json_decode($existingExit->exit_documents, true) ?: [])
                : [];

            if ($request->hasFile('exit_documents')) {
                foreach ($request->file('exit_documents') as $docKey => $docFile) {
                    if ($docFile && $docFile->isValid()) {
                        $filename = $docKey . '_' . $user->id . '_' . time() . '.' . $docFile->getClientOriginalExtension();
                        $docFile->move($exitUploadDir, $filename);
                        $existingDocs[$docKey] = $filename;
                    }
                }
            }

            $pendingSalary = (float) ($exitInput['pending_salary'] ?? 0);
            $leaveEncashment = (float) ($exitInput['leave_encashment'] ?? 0);
            $otherPayments = (float) ($exitInput['other_payments'] ?? 0);
            $deductions = (float) ($exitInput['deductions_recoveries'] ?? 0);
            $netFnf = $pendingSalary + $leaveEncashment + $otherPayments - $deductions;

            $exitPayload = [
                'business_id' => $business_id,
                'user_id' => $user->id,
                'separation_type' => $exitInput['separation_type'] ?? null,
                'date_of_resignation' => ! empty($exitInput['date_of_resignation']) ? $exitInput['date_of_resignation'] : null,
                'reason_for_leaving' => $exitInput['reason_for_leaving'] ?? null,
                'notice_period_days' => isset($exitInput['notice_period_days']) && $exitInput['notice_period_days'] !== '' ? (int) $exitInput['notice_period_days'] : null,
                'last_working_day' => ! empty($exitInput['last_working_day']) ? $exitInput['last_working_day'] : null,
                'resignation_letter_path' => $resignationLetterPath,
                'clearance_data' => json_encode($exitInput['clearance'] ?? []),
                'pending_salary' => $pendingSalary,
                'leave_encashment' => $leaveEncashment,
                'other_payments' => $otherPayments,
                'deductions_recoveries' => $deductions,
                'net_fnf_amount' => $netFnf,
                'fnf_payment_status' => $exitInput['fnf_payment_status'] ?? 'Pending',
                'fnf_payment_date' => ! empty($exitInput['fnf_payment_date']) ? $exitInput['fnf_payment_date'] : null,
                'exit_documents' => json_encode($existingDocs),
                'exit_interview' => $exitInput['exit_interview'] ?? 'Pending',
                'company_assets_returned' => $exitInput['company_assets_returned'] ?? 'No',
                'official_email_deactivated' => $exitInput['official_email_deactivated'] ?? 'No',
                'hrms_access_deactivated' => $exitInput['hrms_access_deactivated'] ?? 'No',
                'final_exit_status' => $exitInput['final_exit_status'] ?? 'Initiated',
                'exit_closure_date' => ! empty($exitInput['exit_closure_date']) ? $exitInput['exit_closure_date'] : null,
                'hr_remarks' => $exitInput['hr_remarks'] ?? null,
                'updated_by' => $auth_id,
                'updated_at' => now(),
            ];

            if ($existingExit) {
                \DB::table('employee_exits')->where('id', $existingExit->id)->update($exitPayload);
            } else {
                $exitPayload['created_at'] = now();
                \DB::table('employee_exits')->insert($exitPayload);
            }
        }

        if ($request->has('rejoining') || $request->hasFile('rejoining_letter')) {
            $rejoinInput = $request->input('rejoining', []);
            $existingRejoin = \DB::table('employee_rejoinings')
                ->where('business_id', $business_id)
                ->where('user_id', $user->id)
                ->first();

            $rejoinUploadDir = public_path('uploads/employee_rejoining');
            if (! is_dir($rejoinUploadDir)) {
                @mkdir($rejoinUploadDir, 0755, true);
            }

            $rejoiningLetterPath = $existingRejoin->rejoining_letter_path ?? null;
            if ($request->hasFile('rejoining_letter')) {
                $file = $request->file('rejoining_letter');
                $filename = 'rejoining_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($rejoinUploadDir, $filename);
                $rejoiningLetterPath = $filename;
            }

            $rejoinPayload = [
                'business_id' => $business_id,
                'user_id' => $user->id,
                'previous_exit_date' => ! empty($rejoinInput['previous_exit_date']) ? $rejoinInput['previous_exit_date'] : null,
                'rejoining_date' => ! empty($rejoinInput['rejoining_date']) ? $rejoinInput['rejoining_date'] : null,
                'rejoining_type' => $rejoinInput['rejoining_type'] ?? null,
                'previous_employee_ref' => $rejoinInput['previous_employee_ref'] ?? null,
                'rejoining_department' => $rejoinInput['rejoining_department'] ?? null,
                'rejoining_designation' => $rejoinInput['rejoining_designation'] ?? null,
                'offered_ctc' => isset($rejoinInput['offered_ctc']) && $rejoinInput['offered_ctc'] !== '' ? (float) $rejoinInput['offered_ctc'] : null,
                'rejoining_status' => $rejoinInput['rejoining_status'] ?? 'Pending',
                'reactivate_hrms_access' => $rejoinInput['reactivate_hrms_access'] ?? 'No',
                'rejoining_letter_path' => $rejoiningLetterPath,
                'hr_remarks' => $rejoinInput['hr_remarks'] ?? null,
                'updated_by' => $auth_id,
                'updated_at' => now(),
            ];

            if ($existingRejoin) {
                \DB::table('employee_rejoinings')->where('id', $existingRejoin->id)->update($rejoinPayload);
            } else {
                $rejoinPayload['created_at'] = now();
                \DB::table('employee_rejoinings')->insert($rejoinPayload);
            }
        }
    }
}