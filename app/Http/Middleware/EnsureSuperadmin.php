<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only a superadmin may use the admin endpoints. Anyone else signed in gets 403.
 */
class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_superadmin) {
            return response()->json(['error' => 'FORBIDDEN', 'message' => 'Superadmin only.'], 403);
        }

        return $next($request);
    }
}
