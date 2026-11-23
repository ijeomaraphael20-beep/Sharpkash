<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * IdempotencyMiddleware
 *
 * Prevents duplicate financial transactions by caching responses
 * keyed by the X-Idempotency-Key header.
 *
 * Usage: Attach to POST routes for financial operations.
 */
class IdempotencyMiddleware
{
    /**
     * Cache TTL: 24 hours in seconds.
     */
    protected const TTL_SECONDS = 86400;

    /**
     * Cache key prefix.
     */
    protected const CACHE_PREFIX = 'idempotency:';

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply to state-changing HTTP methods
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $next($request);
        }

        $idempotencyKey = $request->header('X-Idempotency-Key');

        if (empty($idempotencyKey)) {
            return response()->json([
                'success' => false,
                'message' => 'The X-Idempotency-Key header is required for this request.',
                'error_code' => 'MISSING_IDEMPOTENCY_KEY',
            ], 422);
        }

        // Validate key format (UUID or alphanumeric, max 128 chars)
        if (!preg_match('/^[a-zA-Z0-9\-_]{1,128}$/', $idempotencyKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid X-Idempotency-Key format. Use alphanumeric characters, hyphens, or underscores (max 128 chars).',
                'error_code' => 'INVALID_IDEMPOTENCY_KEY',
            ], 422);
        }

        $userId = $request->user()?->id ?? 'guest';
        $cacheKey = self::CACHE_PREFIX . $userId . ':' . hash('sha256', $idempotencyKey);

        // Check if a cached response exists
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            Log::info('Idempotency cache hit', [
                'user_id'         => $userId,
                'idempotency_key' => $idempotencyKey,
                'route'           => $request->path(),
            ]);

            return response()->json(
                array_merge($cached['body'], ['_idempotent' => true]),
                $cached['status']
            )->withHeaders(array_merge($cached['headers'] ?? [], [
                'X-Idempotency-Replayed' => 'true',
            ]));
        }

        // Store a "processing" lock to prevent race conditions on concurrent identical requests
        $lockKey = $cacheKey . ':lock';
        $lock    = Cache::lock($lockKey, 30);

        if (!$lock->get()) {
            return response()->json([
                'success'    => false,
                'message'    => 'A request with this idempotency key is already being processed. Please wait.',
                'error_code' => 'IDEMPOTENCY_CONFLICT',
            ], 409);
        }

        try {
            // Re-check after acquiring lock (another process may have written the cache)
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return response()->json(
                    array_merge($cached['body'], ['_idempotent' => true]),
                    $cached['status']
                )->withHeaders(['X-Idempotency-Replayed' => 'true']);
            }

            /** @var Response $response */
            $response = $next($request);

            // Cache successful and idempotent-safe responses (2xx and 4xx client errors)
            $status = $response->getStatusCode();
            if ($status < 500) {
                $body = json_decode($response->getContent(), true) ?? [];
                Cache::put($cacheKey, [
                    'status'  => $status,
                    'body'    => $body,
                    'headers' => [],
                ], self::TTL_SECONDS);

                Log::info('Idempotency response cached', [
                    'user_id'         => $userId,
                    'idempotency_key' => $idempotencyKey,
                    'status'          => $status,
                    'route'           => $request->path(),
                ]);
            }

            return $response->header('X-Idempotency-Key', $idempotencyKey);
        } finally {
            $lock->release();
        }
    }
}
