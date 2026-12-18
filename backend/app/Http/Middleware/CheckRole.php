<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            return response()->json(['message' => 'Unauthorized or inactive account.'], 403);
        }

        if (!in_array($user->role?->name, $roles, true)) {
            return response()->json(['message' => 'Forbidden: insufficient role permissions.'], 403);
        }

        return $next($request);
    }
}