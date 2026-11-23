<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * RateLimitByUser
 *
 * Applies different rate limits depending on route type:
 *   - auth endpoints:         10 / min per IP
 *   - financial transactions: 20 / min per authenticated user
 *   - admin:                 200 / min per admin user
 *   - general API:           100 / min per authenticated user
 *
 * Returns 429 with Retry-After header when limit is exceeded.
 */
class RateLimitByUser
{
    /**
     * Rate-limit definitions: [maxAttempts, decaySeconds]
     */
    protected const LIMITS = [
        'auth'        => [10,  60],
        'financial'   => [20,  60],
        'admin'       => [200, 60],
        'api'         => [100, 60],
    ];

    /**
     * Handle an incoming request.
     *
     * @param string $type  One of: auth, financial, admin, api
     */
    public function handle(Request $request, Closure $next, string $type = 'api'): Response
    {
        $type = in_array($type, array_keys(self::LIMITS)) ? $type : 'api';

        [$maxAttempts, $decaySeconds] = self::LIMITS[$type];

        $key = $this->resolveKey($request, $type);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($key);

            return response()->json([
                'success'    => false,
                'message'    => 'Too many requests. Please slow down.',
                'error_code' => 'RATE_LIMIT_EXCEEDED',
                'retry_after_seconds' => $retryAfter,
            ], 429)->withHeaders([
                'Retry-After'          => $retryAfter,
                'X-RateLimit-Limit'    => $maxAttempts,
                'X-RateLimit-Remaining' => 0,
                'X-RateLimit-Reset'    => now()->addSeconds($retryAfter)->getTimestamp(),
            ]);
        }

        RateLimiter::hit($key, $decaySeconds);

        $response = $next($request);

        $remaining = max(0, $maxAttempts - RateLimiter::attempts($key));

        return $response->withHeaders([
            'X-RateLimit-Limit'     => $maxAttempts,
            'X-RateLimit-Remaining' => $remaining,
        ]);
    }

    /**
     * Build an appropriate rate-limit key.
     *
     * - Auth: keyed by IP address (before authentication).
     * - Financial/admin: keyed by user ID.
     * - API: keyed by user ID or IP if unauthenticated.
     */
    protected function resolveKey(Request $request, string $type): string
    {
        return match ($type) {
            'auth'      => 'rl:auth:' . $request->ip(),
            'financial' => 'rl:fin:' . ($request->user()?->id ?? $request->ip()),
            'admin'     => 'rl:admin:' . ($request->user()?->id ?? $request->ip()),
            default     => 'rl:api:' . ($request->user()?->id ?? $request->ip()),
        };
    }
}
