<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $isInstallRoute = $request->is('install') || $request->is('install/*');
        if ($request->is('lang/*')) {
            return $next($request);
        }
        if (! installed() && ! $isInstallRoute) {
            return redirect('/install');
        }
        if (installed() && $isInstallRoute) {
            abort(404);
        }

        return $next($request);
    }
}
