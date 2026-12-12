<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale') ?? $request->user()?->locale ?? (installed() ? setting('locale_default', 'bn') : 'bn');
        app()->setLocale(in_array($locale, ['bn', 'en']) ? $locale : 'bn');
        \Carbon\Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
