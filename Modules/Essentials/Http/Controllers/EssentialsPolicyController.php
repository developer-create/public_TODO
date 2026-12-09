<?php

namespace Modules\Essentials\Http\Controllers;

use App\User;
use App\Utils\ModuleUtil;
use DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\EssentialsPolicy;
use Yajra\DataTables\Facades\DataTables;
use PDF;

class EssentialsPolicyController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $moduleUtil;

    /**
     * Constructor
     */
    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_policy')) {
            abort(403, 'Unauthorized action.');
        }

        $users = $this->getAccessibleUsersForPolicy($business_id);
        $can_edit_policy = $this->canEditPolicyTemplate(auth()->user(), $business_id);

        return view('essentials::policy.index', compact('users', 'can_edit_policy'));
    }

    /**
     * Check whether the current user is allowed to edit company policy templates
     * (Super Admin, Admin, Subadmin, HR Manager, or HR Executive).
     */
    protected function canEditPolicyTemplate($user, $business_id): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->can('superadmin') || $user->hasRole('Admin#'.$business_id) || $this->isSubAdminUser($user, $business_id)) {
            return true;
        }

        // Check HR role or HR Manager / HR Executive designation
        $roleNames = $user->roles->pluck('name')->map(fn ($n) => strtolower((string) $n));
        if ($roleNames->contains(fn ($n) => strpos($n, 'hr') !== false || strpos($n, 'human resource') !== false)) {
            return true;
        }

        if (! empty($user->essentials_designation_id)) {
            $desigName = strtolower((string) DB::table('categories')->where('id', $user->essentials_designation_id)->value('name'));
            if (strpos($desigName, 'hr') !== false || strpos($desigName, 'human resource') !== false) {
                return true;
            }
        }

        $fullName = strtolower(trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')));
        return strpos($fullName, 'hr manager') !== false || strpos($fullName, 'hr executive') !== false;
    }

    /**
     * Find all HR Manager, HR Executive, HR department/role, Admin & Subadmin user IDs
     * so they are notified whenever an employee signs an updated policy.
     */
    protected function getHrNotificationRecipientIds($business_id): array
    {
        $ids = [];

        // 1. Admins & Subadmins by roleId
        $adminIds = User::where('business_id', $business_id)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->whereIn('roleId', [1, 14])
            ->pluck('id')
            ->toArray();
        $ids = array_merge($ids, $adminIds);

        // 2. Users whose designation is HR Manager / HR Executive / Human Resources
        $hrDesigIds = DB::table('categories')
            ->where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%hr manager%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%hr executive%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%human resource%'])
                  ->orWhereRaw('LOWER(name) = ?', ['hr'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['hr %']);
            })
            ->pluck('id')
            ->toArray();

        if (! empty($hrDesigIds)) {
            $byDesig = User::where('business_id', $business_id)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->whereIn('essentials_designation_id', $hrDesigIds)
                ->pluck('id')
                ->toArray();
            $ids = array_merge($ids, $byDesig);
        }

        // 3. Users whose Spatie role name contains HR / Admin / Subadmin
        $byRole = User::where('business_id', $business_id)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%hr%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%human resource%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['admin#%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%subadmin%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%sub-admin%']);
            })
            ->pluck('id')
            ->toArray();
        $ids = array_merge($ids, $byRole);

        // 4. Users whose name itself is HR Manager / HR Executive
        $byName = User::where('business_id', $business_id)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereRaw("LOWER(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) LIKE ?", ['%hr manager%'])
                  ->orWhereRaw("LOWER(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) LIKE ?", ['%hr executive%']);
            })
            ->pluck('id')
            ->toArray();
        $ids = array_merge($ids, $byName);

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Users that current user can access in policy module.
     * - superadmin: all users of business
     * - admin: users from admin's permitted locations
     * - other users: only self
     */
    protected function getAccessibleUsersForPolicy($business_id)
    {
        $current_user = auth()->user();
        $is_superadmin = $current_user->can('superadmin');
        $is_admin = $current_user->hasRole('Admin#'.$business_id);
        $is_subadmin = $this->isSubAdminUser($current_user, $business_id);

        $users_query = User::where('business_id', $business_id)
            ->select(DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as full_name"), 'id');

        if ($is_superadmin) {
            return $users_query->pluck('full_name', 'id');
        }

        if ($is_admin || $is_subadmin) {
            $permitted_locations = $current_user->permitted_locations($business_id);

            if ($permitted_locations !== 'all') {
                $permitted_locations = (array) $permitted_locations;
                if (empty($permitted_locations)) {
                    // Fallback to self if no location is explicitly assigned.
                    return $users_query->where('id', $current_user->id)->pluck('full_name', 'id');
                }
                $users_query->whereIn('location_id', $permitted_locations);
            }

            return $users_query->pluck('full_name', 'id');
        }

        return $users_query->where('id', $current_user->id)->pluck('full_name', 'id');
    }

    /**
     * Validate that current user can access target user policy data.
     */
    protected function canAccessPolicyUser($business_id, $target_user_id)
    {
        $target_user_id = (int) $target_user_id;
        if (empty($target_user_id)) {
            return false;
        }

        $current_user = auth()->user();
        if ($current_user->can('superadmin')) {
            return User::where('business_id', $business_id)->where('id', $target_user_id)->exists();
        }

        $is_admin = $current_user->hasRole('Admin#'.$business_id);
        $is_subadmin = $this->isSubAdminUser($current_user, $business_id);
        if ($is_admin || $is_subadmin) {
            $query = User::where('business_id', $business_id)->where('id', $target_user_id);
            $permitted_locations = $current_user->permitted_locations($business_id);
            if ($permitted_locations !== 'all') {
                $permitted_locations = (array) $permitted_locations;
                if (empty($permitted_locations)) {
                    return (int) $current_user->id === $target_user_id;
                }
                $query->whereIn('location_id', $permitted_locations);
            }

            return $query->exists();
        }

        return (int) $current_user->id === $target_user_id;
    }

    /**
     * Identify sub-admin users reliably across different role-name setups.
     */
    protected function isSubAdminUser($user, $business_id)
    {
        if ((int) ($user->roleId ?? 0) === 14) {
            return true;
        }

        $role_names = $user->roles->pluck('name')->map(function ($name) {
            return strtolower((string) $name);
        });

        // Accept common naming variants like:
        // subadmin, sub-admin, sub admin, SubAdmin#1
        return $role_names->contains(function ($name) use ($business_id) {
            if ($name === 'admin#'.strtolower((string) $business_id)) {
                return false;
            }

            $normalized = str_replace(['-', '_', '#'], ' ', $name);
            return strpos($normalized, 'sub') !== false && strpos($normalized, 'admin') !== false;
        });
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (! auth()->user()->can('essentials.crud_policy')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $users = User::where('business_id', $business_id)->pluck('first_name', 'id');
        $policy_types = EssentialsPolicy::$policy_types;

        return view('essentials::policy.create', compact('users', 'policy_types'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_policy')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['user_id', 'policy_type', 'title', 'content', 'status']);
            $input['business_id'] = $business_id;

            // Handle signature photo upload
            if ($request->hasFile('signature_photo')) {
                $file = $request->file('signature_photo');
                if ($err = $this->validateSignatureFile($file)) {
                    return redirect()->back()->with('status', ['success' => 0, 'msg' => $err]);
                }
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/policy_signatures'), $filename);
                $input['signature_photo'] = $filename;
            }

            if ($input['status'] == 'signed') {
                $input['signed_date'] = now()->format('Y-m-d');
            }

            $policy = EssentialsPolicy::create($input);

            if (! empty($policy->user_id)) {
                \App\Notifications\PortalActivityNotification::sendToUsers(
                    [(int) $policy->user_id],
                    '<strong>Policy Update:</strong> ' . e($policy->title ?? 'Company Policy') . ' has been added to your profile.',
                    url('/hrm/policy'),
                    'fas fa-file-contract bg-purple',
                    'policy',
                    auth()->id()
                );
            }

            $output = [
                'success' => 1,
                'msg' => trans('lang_v1.added_succesfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => 0,
                'msg' => trans('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $policy = EssentialsPolicy::where('business_id', $business_id)->find($id);

        if (! $policy) {
            abort(404, 'Policy not found');
        }

        return view('essentials::policy.show', compact('policy'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! auth()->user()->can('essentials.crud_policy')) {
            abort(403, 'Unauthorized action.');
        }

        $policy = EssentialsPolicy::where('business_id', $business_id)->find($id);

        if (! $policy) {
            abort(404, 'Policy not found');
        }

        $users = User::where('business_id', $business_id)->pluck('first_name', 'id');
        $policy_types = EssentialsPolicy::$policy_types;

        return view('essentials::policy.edit', compact('policy', 'users', 'policy_types'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_policy')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $policy = EssentialsPolicy::where('business_id', $business_id)->find($id);

            if (! $policy) {
                abort(404, 'Policy not found');
            }

            $input = $request->only(['user_id', 'policy_type', 'title', 'content', 'status', 'rejection_reason']);

            // Handle signature photo upload
            if ($request->hasFile('signature_photo')) {
                $file = $request->file('signature_photo');
                if ($err = $this->validateSignatureFile($file)) {
                    return redirect()->back()->with('status', ['success' => 0, 'msg' => $err]);
                }
                // Delete old signature if exists
                if ($policy->signature_photo && file_exists(public_path('uploads/policy_signatures/' . $policy->signature_photo))) {
                    unlink(public_path('uploads/policy_signatures/' . $policy->signature_photo));
                }

                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/policy_signatures'), $filename);
                $input['signature_photo'] = $filename;
            }

            if ($input['status'] == 'signed' && ! $policy->signed_date) {
                $input['signed_date'] = now()->format('Y-m-d');
            }

            $policy->update($input);

            if (! empty($policy->user_id)) {
                \App\Notifications\PortalActivityNotification::sendToUsers(
                    [(int) $policy->user_id],
                    '<strong>Policy Updated:</strong> ' . e($policy->title ?? 'Company Policy') . ' has been updated.',
                    url('/hrm/policy'),
                    'fas fa-file-contract bg-purple',
                    'policy',
                    auth()->id()
                );
            }

            $output = [
                'success' => 1,
                'msg' => trans('lang_v1.updated_succesfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => 0,
                'msg' => trans('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! auth()->user()->can('essentials.crud_policy')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $policy = EssentialsPolicy::where('business_id', $business_id)->find($id);

            if (! $policy) {
                abort(404, 'Policy not found');
            }

            // Delete signature photo if exists
            if ($policy->signature_photo && file_exists(public_path('uploads/policy_signatures/' . $policy->signature_photo))) {
                unlink(public_path('uploads/policy_signatures/' . $policy->signature_photo));
            }

            $policy->delete();

            $output = [
                'success' => 1,
                'msg' => trans('lang_v1.deleted_succesfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => 0,
                'msg' => trans('messages.something_went_wrong'),
            ];
        }

        return redirect()->back()->with(['status' => $output]);
    }

    /**
     * Download policy as PDF
     */
    public function downloadPdf($id)
    {
        $business_id = request()->session()->get('user.business_id');

        $policy = EssentialsPolicy::where('business_id', $business_id)->find($id);

        if (! $policy) {
            abort(404, 'Policy not found');
        }

        $pdf = PDF::loadView('essentials::policy.pdf', compact('policy'));
        return $pdf->download('policy_' . $policy->id . '.pdf');
    }

    /**
     * Get policy template
     */
    public function getTemplate(Request $request)
    {
        $policy_type = $request->input('policy_type');
        
        if (!$policy_type) {
            return response()->json(['success' => false, 'message' => 'Policy type required']);
        }

        $template = \Modules\Essentials\Entities\PolicyTemplates::getTemplate($policy_type, request()->session()->get('user.business_id'));
        $meta = \Modules\Essentials\Entities\PolicyTemplates::getTemplateMeta($policy_type, request()->session()->get('user.business_id'));

        return response()->json([
            'success' => true,
            'template' => $template,
            'meta' => $meta,
        ]);
    }

    /**
     * Save edited company policy template, optionally require re-signing,
     * and notify all active employees about the update.
     */
    public function updateTemplate(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! $this->canEditPolicyTemplate(auth()->user(), $business_id)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $policy_type = (string) $request->input('policy_type', '');
        $content = trim((string) $request->input('content', ''));
        $require_resign = filter_var($request->input('require_resign', true), FILTER_VALIDATE_BOOLEAN);
        $notify_all = filter_var($request->input('notify_all', true), FILTER_VALIDATE_BOOLEAN);

        if (! isset(EssentialsPolicy::$policy_types[$policy_type])) {
            return response()->json(['success' => false, 'message' => 'Invalid policy type.'], 422);
        }
        if ($content === '') {
            return response()->json(['success' => false, 'message' => 'Policy content cannot be empty.'], 422);
        }

        try {
            $meta = \Modules\Essentials\Entities\PolicyTemplates::saveCustomTemplate($business_id, $policy_type, $content, auth()->user());
            $policyTitle = EssentialsPolicy::$policy_types[$policy_type];

            // Reset existing signed records to pending so employees can re-sign the updated policy
            if ($require_resign) {
                EssentialsPolicy::where('business_id', $business_id)
                    ->where('policy_type', $policy_type)
                    ->where('status', 'signed')
                    ->update([
                        'status' => 'pending',
                        'updated_at' => now(),
                    ]);
            }

            $notifiedCount = 0;
            if ($notify_all) {
                $allActiveUserIds = User::where('business_id', $business_id)
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->pluck('id')
                    ->toArray();

                $editorName = $meta['updated_by_name'] ?: 'Admin';
                $msg = '<strong>Policy Updated by ' . e($editorName) . ':</strong> ' . e($policyTitle) . ' has been updated.'
                    . ($require_resign ? ' Please review and sign the updated policy.' : ' Please review the changes.');

                \App\Notifications\PortalActivityNotification::sendToUsers(
                    $allActiveUserIds,
                    $msg,
                    url('/hrm/policy?policy=' . $policy_type),
                    'fas fa-file-contract bg-purple',
                    'policy',
                    auth()->id()
                );
                $notifiedCount = count($allActiveUserIds);
            }

            return response()->json([
                'success' => true,
                'message' => $policyTitle . ' updated successfully' . ($notifiedCount > 0 ? ' and notification sent to ' . $notifiedCount . ' employees.' : '.'),
                'meta' => $meta,
            ]);
        } catch (\Exception $e) {
            \Log::emergency('Policy updateTemplate error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to save policy: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download static policy PDF
     */
    public function downloadPolicyPdf($policy_type)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $policy_types = EssentialsPolicy::$policy_types;

        $title = $policy_types[$policy_type] ?? 'Policy';
        $content = \Modules\Essentials\Entities\PolicyTemplates::getTemplate($policy_type);

        $pdf = PDF::loadView('essentials::policy.static_pdf', compact('title', 'content', 'policy_type'));
        return $pdf->download(strtolower(str_replace(' ', '_', $title)) . '.pdf');
    }

    /**
     * Get policy content for user
     */
    public function getPolicyContent(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $user_id = $request->input('user_id');
        $policy_type = $request->input('policy_type');

        if (!$user_id || !$policy_type) {
            return response()->json(['success' => false, 'message' => 'User and policy type required'], 422);
        }

        if (!array_key_exists($policy_type, EssentialsPolicy::$policy_types)) {
            return response()->json(['success' => false, 'message' => 'Invalid policy type.'], 422);
        }

        if (!$this->canAccessPolicyUser($business_id, $user_id)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $content = \Modules\Essentials\Entities\PolicyTemplates::getTemplate($policy_type);

        // Check if signature exists
        $policy = EssentialsPolicy::where('business_id', $business_id)
                                  ->where('user_id', $user_id)
                                  ->where('policy_type', $policy_type)
                                  ->first();

        $signature = null;
        if ($policy && $policy->signature_photo) {
            $signature = asset('uploads/policy_signatures/' . $policy->signature_photo);
        }

        return response()->json([
            'success' => true,
            'content' => $content,
            'signature' => $signature
        ]);
    }

    /**
     * Save user signature
     */
    /**
     * Validate uploaded signature image (JPG/JPEG/PNG, max 2MB, valid image).
     */
    private function validateSignatureFile($file): ?string
    {
        if (! $file || ! $file->isValid()) {
            return 'Invalid signature file uploaded.';
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());
        $allowedExts = ['jpg', 'jpeg', 'png'];
        $allowedMimes = ['image/jpeg', 'image/png'];

        if (! in_array($ext, $allowedExts, true) || ! in_array($mime, $allowedMimes, true)) {
            return 'Only JPG, JPEG, or PNG signature images are allowed.';
        }

        $maxBytes = 2 * 1024 * 1024; // 2 MB
        if ((int) $file->getSize() > $maxBytes) {
            return 'Signature image size must not exceed 2 MB.';
        }

        $realPath = $file->getRealPath();
        if (! $realPath || @getimagesize($realPath) === false) {
            return 'Uploaded file is not a valid image.';
        }

        return null;
    }

    public function saveSignature(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $user_id = $request->input('user_id');
        $policy_type = $request->input('policy_type');

        if (!$user_id || !$policy_type) {
            return response()->json(['success' => false, 'message' => 'User and policy type required'], 422);
        }

        if (!array_key_exists($policy_type, EssentialsPolicy::$policy_types)) {
            return response()->json(['success' => false, 'message' => 'Invalid policy type.'], 422);
        }

        if (!$this->canAccessPolicyUser($business_id, $user_id)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        try {
            $user = User::find($user_id);
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found']);
            }

            // Check if policy is already signed
            $existingPolicy = EssentialsPolicy::where('business_id', $business_id)
                                              ->where('user_id', $user_id)
                                              ->where('policy_type', $policy_type)
                                              ->where('status', 'signed')
                                              ->first();
            
            // Block re-signing if this specific policy is already signed.
            if ($existingPolicy && $existingPolicy->signature_photo
                && file_exists(public_path('uploads/policy_signatures/' . $existingPolicy->signature_photo))) {
                return response()->json([
                    'success' => false,
                    'message' => 'This policy has already been signed and acknowledged. Cannot sign again.'
                ]);
            }

            // Handle signature upload to policy storage
            if ($request->hasFile('signature')) {
                $file = $request->file('signature');

                if ($err = $this->validateSignatureFile($file)) {
                    return response()->json(['success' => false, 'message' => $err], 422);
                }

                // Create directory if not exists
                if (!file_exists(public_path('uploads/policy_signatures'))) {
                    mkdir(public_path('uploads/policy_signatures'), 0755, true);
                }

                $filename = time() . '_' . $user_id . '_signature.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/policy_signatures'), $filename);
            } else {
                return response()->json(['success' => false, 'message' => 'No signature file provided']);
            }

            // Find or create policy record
            $policy = EssentialsPolicy::firstOrNew([
                'business_id' => $business_id,
                'user_id' => $user_id,
                'policy_type' => $policy_type
            ]);

            $policy_types = EssentialsPolicy::$policy_types;

            $policy->title = $policy_types[$policy_type];
            $policy->content = \Modules\Essentials\Entities\PolicyTemplates::getTemplate($policy_type);
            // Replace old signature file if this policy already had one
            if (!empty($policy->signature_photo) && file_exists(public_path('uploads/policy_signatures/' . $policy->signature_photo))) {
                @unlink(public_path('uploads/policy_signatures/' . $policy->signature_photo));
            }
            $policy->signature_photo = $filename;
            $policy->status = 'signed';
            $policy->signed_date = now()->format('Y-m-d');
            $policy->save();

            // Notify HR Manager, HR Executive, Admin & Subadmin when an employee signs (or re-signs) a policy
            $hrRecipientIds = $this->getHrNotificationRecipientIds($business_id);
            $policyMeta = \Modules\Essentials\Entities\PolicyTemplates::getTemplateMeta($policy_type, $business_id);
            $isUpdatedPolicy = ! empty($policyMeta['is_custom']);
            $signerName = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
            $notifTitle = $isUpdatedPolicy ? 'Updated Policy Signed' : 'Policy Signed';
            $notifBody = $isUpdatedPolicy
                ? '<strong>' . $notifTitle . ':</strong> ' . e($signerName) . ' signed the updated ' . e($policy->title) . '.'
                : '<strong>' . $notifTitle . ':</strong> ' . e($signerName) . ' signed ' . e($policy->title) . '.';

            \App\Notifications\PortalActivityNotification::sendToUsers(
                $hrRecipientIds,
                $notifBody,
                url('/hrm/policy?user_id=' . $user_id . '&policy=' . $policy_type),
                'fas fa-signature bg-green',
                'policy',
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Signature saved successfully',
                'user_name' => $user->first_name . ' ' . $user->last_name,
                'signed_date' => now()->format('d-m-Y')
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error saving signature: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Download user-specific policy PDF
     */
    public function downloadUserPolicyPdf(Request $request)
    {
        try {
            $business_id = request()->session()->get('user.business_id');
            $user_id = $request->input('user_id');
            $policy_type = $request->input('policy_type');

            if (!$user_id || !$policy_type) {
                abort(400, 'User and policy type required');
            }

            if (!$this->canAccessPolicyUser($business_id, $user_id)) {
                abort(403, 'Unauthorized action.');
            }

            $user = User::find($user_id);
            if (!$user) {
                abort(404, 'User not found');
            }

            // Check if user has signed the policy
            $policy = EssentialsPolicy::where('business_id', $business_id)
                                      ->where('user_id', $user_id)
                                      ->where('policy_type', $policy_type)
                                      ->first();

            // Check if this specific policy is signed with signature file.
            $has_signature = $policy
                && $policy->status === 'signed'
                && !empty($policy->signature_photo)
                && file_exists(public_path('uploads/policy_signatures/' . $policy->signature_photo));

            if (!$has_signature) {
                // Return HTML response with error message
                return response('<html><body><h2>Cannot Download PDF</h2><p>User must sign and acknowledge the policy first.</p><script>setTimeout(function(){ window.close(); }, 3000);</script></body></html>', 403);
            }

            if (!$policy) {
                // Create temporary policy object for PDF
                $policy = new EssentialsPolicy();
                $policy->id = null;
                $policy->user_id = $user_id;
                $policy->policy_type = $policy_type;
                $policy->business_id = $business_id;
                
                $policy_types = EssentialsPolicy::$policy_types;

                $policy->title = $policy_types[$policy_type] ?? $policy_type;
                $policy->content = \Modules\Essentials\Entities\PolicyTemplates::getTemplate($policy_type);
                $policy->status = 'signed';
                $policy->signed_date = now()->format('Y-m-d');
                $policy->signature_photo = null;
                $policy->created_at = now();
            }

            // Always use latest template content so downloaded PDF matches current policy page content.
            $policy->content = \Modules\Essentials\Entities\PolicyTemplates::getTemplate($policy_type);

            // Explicitly set the user relationship
            $policy->setRelation('user', $user);

            $pdf = PDF::loadView('essentials::policy.pdf', compact('policy'));
            $pdf->setOption('isPhpEnabled', false);
            $pdf->setOption('isRemoteEnabled', false);
            $pdf->setOption('enable-local-file-access', true);

            // Force file download response (do not render HTML fallback in browser tab).
            return $pdf->download('policy_' . $user->first_name . '_' . $policy_type . '.pdf');
        } catch (\Exception $e) {
            \Log::emergency('PDF Generation Error - File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return redirect()->back()->with('status', [
                'success' => 0,
                'msg' => 'Unable to generate PDF right now. Please try again.',
            ]);
        }
    }

    /**
     * Get user signature for policy
     */
    public function getUserSignature(Request $request)
    {
        try {
            $business_id = request()->session()->get('user.business_id');
            $user_id = $request->input('user_id');
            $policy_type = $request->input('policy_type');

            if (!$user_id || !$policy_type) {
                return response()->json(['success' => false, 'message' => 'User and policy type required']);
            }

            if (!$this->canAccessPolicyUser($business_id, $user_id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }

            // Get user
            $user = User::find($user_id);
            
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found']);
            }

            // Check if signature exists in policy table
            $policy = EssentialsPolicy::where('business_id', $business_id)
                                      ->where('user_id', $user_id)
                                      ->where('policy_type', $policy_type)
                                      ->first();

            if ($policy && $policy->status === 'signed' && $policy->signature_photo) {
                $signaturePath = public_path('uploads/policy_signatures/' . $policy->signature_photo);
                
                if (file_exists($signaturePath)) {
                    $ext = strtolower(pathinfo($signaturePath, PATHINFO_EXTENSION));
                    $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : ($ext === 'gif' ? 'image/gif' : ($ext === 'webp' ? 'image/webp' : 'image/png'));
                    $signatureDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($signaturePath));

                    return response()->json([
                        'success' => true,
                        'signature' => asset('uploads/policy_signatures/' . $policy->signature_photo),
                        'signature_data_uri' => $signatureDataUri,
                        'signed_date' => $policy->signed_date ? \Carbon\Carbon::parse($policy->signed_date)->format('d-m-Y') : now()->format('d-m-Y'),
                        'user_name' => $user->first_name . ' ' . $user->last_name
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'No signature found'
            ]);
        } catch (\Exception $e) {
            \Log::emergency('Get Signature Error - File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error loading signature: ' . $e->getMessage()
            ], 500);
        }
    }
}
