<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use App\Jobs\WriteAuditLog;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuditLogMiddleware
 *
 * Logs all data-modifying requests (POST, PUT, PATCH, DELETE) to an audit_logs
 * table via an async queue job.
 *
 * NEVER logs: passwords, payment credentials, private keys, secrets.
 */
class AuditLogMiddleware
{
    /**
     * Fields that must NEVER be logged regardless of context.
     */
    protected const SENSITIVE_FIELDS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'secret',
        'private_key',
        'api_key',
        'api_secret',
        'bvn',
        'nin',
        'card_number',
        'cvv',
        'pin',
        'otp',
        'token',
        'refresh_token',
        'access_token',
        'secret_key',
        'signing_key',
        'webhook_secret',
    ];

    /**
     * HTTP methods that modify data.
     */
    protected const AUDITED_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!in_array($request->method(), self::AUDITED_METHODS)) {
            return $response;
        }

        try {
            $this->dispatchAuditJob($request, $response);
        } catch (\Throwable $e) {
            // Never let audit logging break a real request
            Log::error('AuditLogMiddleware failed to dispatch job', [
                'error' => $e->getMessage(),
                'route' => $request->path(),
            ]);
        }

        return $response;
    }

    /**
     * Dispatch the audit log to a queue worker.
     */
    protected function dispatchAuditJob(Request $request, Response $response): void
    {
        $user = Auth::user();

        $payload = [
            'user_id'         => $user?->id,
            'user_email'      => $user?->email,
            'ip_address'      => $request->ip(),
            'user_agent'      => $request->userAgent(),
            'method'          => $request->method(),
            'route'           => $request->path(),
            'route_name'      => $request->route()?->getName(),
            'request_body'    => $this->sanitizeBody($request->all()),
            'query_params'    => $this->sanitizeBody($request->query()),
            'response_status' => $response->getStatusCode(),
            'timestamp'       => now()->toIso8601String(),
        ];

        // Dispatch asynchronously so it never blocks the response
        dispatch(new WriteAuditLog($payload))->onQueue('audit');
    }

    /**
     * Sanitize request body — recursively remove all sensitive fields.
     */
    protected function sanitizeBody(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_FIELDS)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeBody($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
