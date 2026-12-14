<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * All Utils instance.
     */
    protected $businessUtil;

    protected $moduleUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(BusinessUtil $businessUtil, ModuleUtil $moduleUtil)
    {
        $this->middleware('guest')->except('logout');
        $this->businessUtil = $businessUtil;
        $this->moduleUtil = $moduleUtil;
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Change authentication from email to username
     *
     * @return void
     */
    public function username()
    {
        return 'username';
    }

    public function logout()
    {
        $this->businessUtil->activityLog(auth()->user(), 'logout');

        request()->session()->flush();
        \Auth::logout();

        return redirect('/login');
    }

    /**
     * The user has been authenticated.
     * Check if the business is active or not.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return mixed
     */
    protected function authenticated(Request $request, $user)
    {
        $this->businessUtil->activityLog($user, 'login', null, [], false, $user->business_id);

        if (! $user->business->is_active) {
            \Auth::logout();

            return redirect('/login')
              ->with(
                  'status',
                  ['success' => 0, 'msg' => __('lang_v1.business_inactive')]
              );
        } elseif ($user->status != 'active') {
            \Auth::logout();

            return redirect('/login')
              ->with(
                  'status',
                  ['success' => 0, 'msg' => __('lang_v1.user_inactive')]
              );
        } elseif (! $user->allow_login) {
            \Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.login_not_allowed')]
                );
        } elseif (($user->user_type == 'user_customer') && ! $this->moduleUtil->hasThePermissionInSubscription($user->business_id, 'crm_module')) {
            \Auth::logout();

            return redirect('/login')
                ->with(
                    'status',
                    ['success' => 0, 'msg' => __('lang_v1.business_dont_have_crm_subscription')]
                );
        }

        $geofence = config('constants.office_login_geofence', []);
        $isAdmin = $user->hasRole('Admin#' . $user->business_id)
            || $user->roles()->where('name', 'like', 'Admin#%')->exists()
            || $user->can('superadmin');
        if (! $isAdmin && ! empty($geofence['enabled']) && strcasecmp(trim((string) ($user->employment_type ?? '')), 'Office') === 0) {
            $rawLat = $request->input('login_lat');
            $rawLng = $request->input('login_lng');

            if ($rawLat === null || $rawLat === '' || $rawLng === null || $rawLng === '' || ! is_numeric($rawLat) || ! is_numeric($rawLng)) {
                \Auth::logout();

                return redirect('/login')
                    ->withInput($request->only('username', 'remember'))
                    ->with('status', [
                        'success' => 0,
                        'msg' => 'Office users ke liye browser location allow karna zaroori hai. Kripya location permission allow karke dobara login karein.',
                    ]);
            }

            $userLat = (float) $rawLat;
            $userLng = (float) $rawLng;
            if ($userLat < -90 || $userLat > 90 || $userLng < -180 || $userLng > 180) {
                \Auth::logout();

                return redirect('/login')
                    ->withInput($request->only('username', 'remember'))
                    ->with('status', [
                        'success' => 0,
                        'msg' => 'Invalid location coordinates received. Kripya dobara login karein.',
                    ]);
            }

            $officeLat = (float) ($geofence['latitude'] ?? 23.236469462216103);
            $officeLng = (float) ($geofence['longitude'] ?? 77.39881327088608);
            $maxRadius = (float) ($geofence['radius_meters'] ?? 300);
            $distanceMeters = $this->calculateDistanceMeters($userLat, $userLng, $officeLat, $officeLng);

            if ($distanceMeters > $maxRadius) {
                \Auth::logout();

                return redirect('/login')
                    ->withInput($request->only('username', 'remember'))
                    ->with('status', [
                        'success' => 0,
                        'msg' => 'Aap office location ke ' . (int) round($maxRadius) . 'm range se bahar hain (Current distance: ' . (int) round($distanceMeters) . 'm). Office users sirf office range se hi login kar sakte hain.',
                    ]);
            }
        }

        if (! empty($user->dob)) {
            try {
                $tz = optional($user->business)->time_zone ?: config('app.timezone');
                $today = \Carbon\Carbon::now($tz);
                $dob = \Carbon\Carbon::parse($user->dob);
                if ($dob->month === $today->month && $dob->day === $today->day) {
                    $request->session()->put('show_birthday_popup', true);
                }
            } catch (\Exception $e) {
                // Ignore invalid DOB dates
            }
        }

        $request->session()->put('show_lead_pending_tasks_popup', true);
    }

    protected function redirectTo()
    {
        $user = \Auth::user();
        if (! $user->can('dashboard.data') && $user->can('sell.create')) {
            return '/pos/create';
        }

        if ($user->user_type == 'user_customer') {
            return 'contact/contact-dashboard';
        }

        return '/home';
    }

    /**
     * Calculate great-circle distance in meters between two lat/lng points (Haversine).
     */
    protected function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
