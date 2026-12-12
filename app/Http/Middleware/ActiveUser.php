<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && ! $u->is_active) {
            Auth::logout();

            return redirect()->route('login')->with('err', __('Your account is inactive.'));
        }
        $days = (int) setting('password_expiry_days', 0);
        if ($u && $days > 0 && ! $request->routeIs('profile*', 'logout') && (! $u->password_changed_at || $u->password_changed_at->lt(now()->subDays($days)))) {
            return redirect()->route('profile')->with('err', __('Your password has expired. Please set a new password.'));
        }

        return $next($request);
    }
}
