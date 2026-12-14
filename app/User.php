<?php

namespace App;

use DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use HasRoles;
    use HasApiTokens;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
   protected $guarded = ['id']; // keep this
   // protected $fillable = ['password']; // add this line


    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    // change api guard to web
    protected $guard_name = 'web';

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */

    /**
     * Get the business that owns the user.
     */
    public function business()
    {
        return $this->belongsTo(\App\Business::class);
    }

    public function scopeUser($query)
    {
        return $query->where('users.user_type', 'user');
    }

    public function scopeActive($query)
    {
        return $query->where('users.status', 'active')
                     ->where('users.allow_login', 1);
    }

    public function scopeNotLeft($query, $date = null)
    {
        $check_date = ! empty($date) ? $date : \Carbon\Carbon::now()->format('Y-m-d');

        return $query->where(function ($q) use ($check_date) {
            $q->whereNull('users.leaving_date')
              ->orWhere('users.leaving_date', '>=', $check_date);
        });
    }

    public function scopeActiveAndNotLeft($query, $date = null)
    {
        return $query->active()->notLeft($date);
    }

    public function scopePayrollEligible($query)
    {
        return $query;
    }

    public function isPayrollEligible(): bool
    {
        return true;
    }
protected $fillable = [
    'user_type',
    'roleId',
    'surname',
    'first_name',
    'last_name',
    'username',
    'email',
    'password',
    'language',
    'contact_no',
    'address',
    'fcmtoken',
    'business_id',
    'essentials_department_id',
    'essentials_designation_id',
    'essentials_salary',
    'essentials_pay_period',
    'essentials_pay_cycle',
    'available_at',
    'paused_at',
    'max_sales_discount_percent',
    'allow_login',
    'status',
    'is_enable_service_staff_pin',
    'service_staff_pin',
    'crm_contact_id',
    'is_cmmsn_agnt',
    'cmmsn_percent',
    'selected_contacts',
    'dob',
    'joining_date',
    'leaving_date',
    'gender',
    'marital_status',
    'blood_group',
    'contact_number',
    'alt_number',
    'family_number',
    'fb_link',
    'twitter_link',
    'social_media_1',
    'social_media_2',
    'permanent_address',
    'current_address',
    'guardian_name',
    'custom_field_1',
    'custom_field_2',
    'custom_field_3',
    'custom_field_4',
    'bank_details',
    'id_proof_name',
    'id_proof_number',
    'location_id',
];

    /**
     * The contact the user has access to.
     * Applied only when selected_contacts is true for a user in
     * users table
     */
    public function contactAccess()
    {
        return $this->belongsToMany(\App\Contact::class, 'user_contact_access');
    }

    public function lastMessage()
    {
        return $this->hasOne(Message::class, 'sender_id')->latest();
    }


    /**
     * Get all of the users's notes & documents.
     */
    public function documentsAndnote()
    {
        return $this->morphMany(\App\DocumentAndNote::class, 'notable');
    }

    /**
     * Creates a new user based on the input provided.
     *
     * @return object
     */
    public static function create_user($details)
    {
        $user = User::create([
            'surname' => $details['surname'],
            'first_name' => $details['first_name'],
            'last_name' => $details['last_name'],
            'username' => $details['username'],
            'email' => $details['email'],
            'password' => Hash::make($details['password']),
            'language' => ! empty($details['language']) ? $details['language'] : 'en',
        ]);

        return $user;
    }

    /**
     * Gives locations permitted for the logged in user
     *
     * @param: int $business_id
     *
     * @return string or array
     */
    public function permitted_locations($business_id = null)
    {
        $user = $this;

        if ($user->can('access_all_locations')) {
            return 'all';
        } else {
            $business_id = ! is_null($business_id) ? $business_id : null;
            if (empty($business_id) && auth()->check()) {
                $business_id = auth()->user()->business_id;
            }
            if (empty($business_id) && session()->has('business')) {
                $business_id = session('business.id');
            }

            $permitted_locations = [];
            $all_locations = BusinessLocation::where('business_id', $business_id)->get();
            $permissions = $user->permissions->pluck('name')->all();
            foreach ($all_locations as $location) {
                if (in_array('location.'.$location->id, $permissions)) {
                    $permitted_locations[] = $location->id;
                }
            }

            return $permitted_locations;
        }
    }

    /**
     * Returns if a user can access the input location
     *
     * @param: int $location_id
     *
     * @return bool
     */
    public static function can_access_this_location($location_id, $business_id = null)
    {
        $permitted_locations = auth()->user()->permitted_locations($business_id);

        if ($permitted_locations == 'all' || in_array($location_id, $permitted_locations)) {
            return true;
        }

        return false;
    }

    public function scopeOnlyPermittedLocations($query)
    {
        $user = auth()->user();
        $business_id = $user->business_id;
        $permitted_locations = $user->permitted_locations($business_id);
        $user_role_id = $user->roleId ?? 0;
        $is_admin = $user->hasAnyPermission('Admin#'.$business_id);

        if ($permitted_locations != 'all' && ! $user->can('superadmin') && ! $is_admin) {
            // Filter by location_id for users directly assigned to those locations
            // and check permission for access
            return $query->where(function ($q) use ($permitted_locations) {
                $q->whereIn('users.location_id', (array)$permitted_locations);
            });
        } else {
            return $query;
        }
    }

    /**
     * Return list of users dropdown for a business
     *
     * @param $business_id int
     * @param $prepend_none = true (boolean)
     * @param $include_commission_agents = false (boolean)
     * @return array users
     */
    public static function forDropdown($business_id, $prepend_none = true, $include_commission_agents = false, $prepend_all = false, $check_location_permission = false, $only_active = true)
    {
        $query = User::where('business_id', $business_id)
                    ->user();

        if ($only_active) {
            $query->active()->notLeft();
        }

        if (! $include_commission_agents) {
            $query->where('is_cmmsn_agnt', 0);
        }

        if ($check_location_permission) {
            $query->onlyPermittedLocations();
        }

        $all_users = $query->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"))->get();
        $users = $all_users->pluck('full_name', 'id');

        //Prepend none
        if ($prepend_none) {
            $users = $users->prepend(__('lang_v1.none'), '');
        }

        //Prepend all
        if ($prepend_all) {
            $users = $users->prepend(__('lang_v1.all'), '');
        }

        return $users;
    }

    /**
     * Return list of sales commission agents dropdown for a business
     *
     * @param $business_id int
     * @param $prepend_none = true (boolean)
     * @return array users
     */
    public static function saleCommissionAgentsDropdown($business_id, $prepend_none = true, $only_active = true)
    {
        $all_cmmsn_agnts = User::where('business_id', $business_id)
                        ->where('is_cmmsn_agnt', 1);

        if ($only_active) {
            $all_cmmsn_agnts->active()->notLeft();
        }

        $all_cmmsn_agnts = $all_cmmsn_agnts->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"));

        $users = $all_cmmsn_agnts->pluck('full_name', 'id');

        //Prepend none
        if ($prepend_none) {
            $users = $users->prepend(__('lang_v1.none'), '');
        }

        return $users;
    }

    /**
     * Return list of users dropdown for a business
     *
     * @param $business_id int
     * @param $prepend_none = true (boolean)
     * @param $prepend_all = false (boolean)
     * @return array users
     */
    public static function allUsersDropdown($business_id, $prepend_none = true, $prepend_all = false, $only_active = true)
    {
        $query = User::where('business_id', $business_id);

        if ($only_active) {
            $query->active()->notLeft();
        }

        $all_users = $query->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"));

        $users = $all_users->pluck('full_name', 'id');

        //Prepend none
        if ($prepend_none) {
            $users = $users->prepend(__('lang_v1.none'), '');
        }

        //Prepend all
        if ($prepend_all) {
            $users = $users->prepend(__('lang_v1.all'), '');
        }

        return $users;
    }

    /**
     * Get the user's full name.
     *
     * @return string
     */
    public function getUserFullNameAttribute()
    {
        return "{$this->surname} {$this->first_name} {$this->last_name}";
    }
    //ashok start 
        public function department()
    {
        return $this->belongsTo(\App\Category::class, 'essentials_department_id')
                    ->where('category_type', 'hrm_department');
    }

 //ashok end
    /**
     * Return true/false based on selected_contact access
     *
     * @return bool
     */
    public static function isSelectedContacts($user_id)
    {
        $user = User::findOrFail($user_id);

        return (bool) $user->selected_contacts;
    }

    public function getRoleNameAttribute()
    {
        $role_name_array = $this->getRoleNames();
        $role_name = ! empty($role_name_array[0]) ? explode('#', $role_name_array[0])[0] : '';

        return $role_name;
    }

    public function media()
    {
        return $this->morphOne(\App\Media::class, 'model')->whereNull('model_media_type');
    }

    public function allMedia()
    {
        return $this->morphMany(\App\Media::class, 'model');
    }

    /**
     * Find the user instance for the given username.
     *
     * @param  string  $username
     * @return \App\User
     */
    public function findForPassport($username)
    {
        return $this->where('username', $username)->first();
    }

    /**
     * Get the contact for the user.
     */
    public function contact()
    {
        return $this->belongsTo(\Modules\Crm\Entities\CrmContact::class, 'crm_contact_id');
    }

    /**
     * Get the products image.
     *
     * @return string
     */
    public function getImageUrlAttribute()
    {
        if (isset($this->media->display_url)) {
            $img_src = $this->media->display_url;
        } else {
            $img_src = 'https://ui-avatars.com/api/?name='.$this->first_name;
        }

        return $img_src;
    }
    public function tasks()
{
    return $this->hasMany(\Modules\Essentials\Entities\ToDo::class, 'user_id');
}

    /**
     * Projects assigned to the user.
     */
    public function assignedProjects()
    {
        return $this->belongsToMany(\App\ProjectChecklist::class, 'project_checklist_user');
    }

    /**
     * Projects the user observes (view/track only).
     */
    public function observedProjects()
    {
        return $this->belongsToMany(\App\ProjectChecklist::class, 'project_checklist_observer');
    }

    /**
     * Attributes to be logged for activity
     */
    public function getLogPropertiesAttribute()
    {
        return [
            'surname', 'first_name', 'last_name', 'email', 'username',
            'status', 'allow_login', 'contact_number', 'alt_number',
            'location_id', 'roleId', 'cmmsn_percent', 'max_sales_discount_percent',
            'gender', 'marital_status', 'blood_group', 'dob',
            'permanent_address', 'current_address', 'guardian_name',
            'selected_contacts', 'is_enable_service_staff_pin',
            'id_proof_name', 'id_proof_number', 'family_number',
            'custom_field_1', 'custom_field_2', 'custom_field_3', 'custom_field_4',
        ];
    }
}
