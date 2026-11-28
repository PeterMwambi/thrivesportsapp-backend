<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureReadOnlyAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Administrators have unrestricted access.
        if ($user->isAdministrator()) {
            return $next($request);
        }

        // Coaches can only perform read operations.
        if ($user->isCoach()) {
            $readMethods = ['GET', 'HEAD', 'OPTIONS'];

            if (in_array($request->method(), $readMethods, true)) {
                return $next($request);
            }
        }

        return response()->json([
            'message' => 'You are not authorized to perform this action.',
        ], 403);
    }
}
