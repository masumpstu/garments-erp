<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $r->validate(['login' => 'required|string', 'password' => 'required|string']);
        $key = 'login:'.Str::lower($r->login).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput()->with('err', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));
        }
        $login = trim($r->login);
        $user = User::where('email', $login)->orWhere('username', $login)->orWhere('phone', $login)->first();
        $ok = $user && \Hash::check($r->password, $user->password);
        LoginHistory::create(['user_id' => $user?->id, 'login' => $login, 'ip' => $r->ip(), 'user_agent' => substr((string) $r->userAgent(), 0, 500), 'success' => $ok && $user->is_active, 'created_at' => now()]);
        if (! $ok) {
            RateLimiter::hit($key, 60);

            return back()->withInput()->with('err', __('Login details are not correct.'));
        }
        if (! $user->is_active) {
            return back()->withInput()->with('err', __('Your account is inactive.'));
        }
        RateLimiter::clear($key);
        Auth::login($user, $r->boolean('remember'));
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        session(['locale' => $user->locale]);

        $home = $user->hasPermission('dashboard.view') ? route('dashboard') : route('my.home');

        return redirect()->intended($home);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
