<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (!$user->is_admin) {
            return response()->json([
                'success'    => false,
                'message'    => 'Administrator access required.',
                'error_code' => 'FORBIDDEN_ADMIN_ONLY',
            ], 403);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success'    => false,
                'message'    => 'Admin account is not active.',
                'error_code' => 'ACCOUNT_INACTIVE',
            ], 403);
        }

        if ($role !== null && !$user->hasRole($role) && !$user->hasRole('super_admin')) {
            return response()->json([
                'success'    => false,
                'message'    => "Insufficient admin privileges. Required role: {$role}.",
                'error_code' => 'INSUFFICIENT_ROLE',
            ], 403);
        }

        return $next($request);
    }
}
