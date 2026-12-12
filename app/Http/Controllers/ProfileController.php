<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show()
    {
        return view('profile', ['user' => auth()->user()]);
    }

    public function update(Request $r)
    {
        $u = $r->user();
        $data = $r->validate([
            'name' => 'required|max:190',
            'phone' => 'nullable|max:20',
            'locale' => 'required|in:bn,en',
            'numerals' => 'nullable|in:bn,en',
        ]);
        $u->update($data);
        session(['locale' => $u->locale, 'numerals' => $u->numerals]);

        return back()->with('ok', __('Profile updated.'));
    }

    public function password(Request $r)
    {
        $r->validate(['current_password' => 'required', 'password' => array_merge(['required', 'confirmed'], [password_rule()])]);
        if (! Hash::check($r->current_password, $r->user()->password)) {
            return back()->withErrors(['current_password' => __('Current password is not correct.')]);
        }
        $r->user()->update(['password' => $r->password, 'password_changed_at' => now()]);

        return back()->with('ok', __('Password changed.'));
    }

    public function locale(string $locale)
    {
        abort_unless(in_array($locale, ['bn', 'en']), 404);
        session(['locale' => $locale]);
        auth()->user()?->update(['locale' => $locale]);

        return back();
    }

    public function numerals()
    {
        $now = use_bn_digits() ? 'en' : 'bn';
        session(['numerals' => $now]);
        auth()->user()?->update(['numerals' => $now]);

        return back();
    }

    public function company(Request $r)
    {
        abort_unless($r->user()->isSuperAdmin(), 403);
        session(['company_id' => (int) $r->company_id]);

        return back();
    }
}
