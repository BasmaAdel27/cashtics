<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FilamentAdminAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // Restrict access to only 'admin' and 'superadmin' roles
        if (!$user || !$user->hasAnyRole(['admin', 'superadmin'])) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}
