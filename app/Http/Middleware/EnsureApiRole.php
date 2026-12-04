<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiRole
{
    /**
     * Restrict an API route to one or more roles, e.g. middleware('api.role:cook,restaurant').
     * Always responds with JSON so it is safe for the mobile app / SPA.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required.',
            ], 401);
        }

        if (! in_array($user->role?->value, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to this resource.',
            ], 403);
        }

        return $next($request);
    }
}