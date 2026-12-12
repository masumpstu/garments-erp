<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$perms)
    {
        $user = $request->user();
        abort_unless($user, 401);
        foreach ($perms as $p) {
            if ($user->hasPermission($p)) {
                return $next($request);
            }
        }
        abort(403, __('You do not have permission for this page.'));
    }
}
