<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only a superadmin may use the admin endpoints and pages. Anyone else gets 403.
 */
class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_superadmin) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'FORBIDDEN', 'message' => 'Superadmin only.'], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
