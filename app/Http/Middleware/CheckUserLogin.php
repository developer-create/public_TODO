<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckUserLogin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if (empty($user)) {
            return $next($request);
        }

        $logoutResponse = $this->validateActiveUser($request, $user);
        if ($logoutResponse) {
            return $logoutResponse;
        }

        return $next($request);
    }

    /**
     * Block inactive / login-disabled users and force logout.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse|null
     */
    public function validateActiveUser(Request $request, $user)
    {
        if ($user->user_type == 'user_customer') {
            return null;
        }

        if ($user->can('superadmin')) {
            return null;
        }

        $message = null;

        if (empty($user->business) || ! $user->business->is_active) {
            $message = __('lang_v1.business_inactive');
        } elseif ($user->status != 'active') {
            $message = __('lang_v1.user_inactive');
        } elseif (empty($user->allow_login)) {
            $message = __('lang_v1.login_not_allowed');
        }

        if (empty($message)) {
            return null;
        }

        \Auth::logout();
        $request->session()->flush();

        if ($request->expectsJson()) {
            return response()->json(['success' => 0, 'msg' => $message], 403);
        }

        return redirect('/login')->with('status', ['success' => 0, 'msg' => $message]);
    }
}
