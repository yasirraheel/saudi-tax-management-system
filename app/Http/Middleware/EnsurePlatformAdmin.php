<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;

/** API admin routes accept only platform admin tokens, never company user tokens. */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() instanceof Admin, 403, 'Platform admin access only.');
        return $next($request);
    }
}
