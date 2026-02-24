<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBlockedUser
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_blocked) {
            // Revoke all tokens to force logout
            $user->tokens()->delete();

            return response()->json([
                'success' => false,
                'message' => trans('api.you_have_been_blocked'),
            ], 403);
        }

        return $next($request);
    }
}
