<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiToken
{
    /**
     * Authenticate API requests via the api_token column on users.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? $request->input('api_token');

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'API token is required.',
            ], 401);
        }

        $user = \App\Models\User::where('api_token', $token)->where('status', 'active')->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or inactive API token.',
            ], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
