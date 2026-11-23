<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * VerifyWebhookSignature
 *
 * Verifies cryptographic HMAC signatures on incoming webhooks:
 *   - Paystack:    X-Paystack-Signature (HMAC-SHA512 of raw payload with secret key)
 *   - Flutterwave: verifi-hash header (constant-time comparison against configured secret hash)
 *   - Generic:     Configurable HMAC header & algorithm (default X-Webhook-Signature, sha256)
 *
 * Rejects invalid or missing signatures with HTTP 401 and logs every verification attempt.
 */
class VerifyWebhookSignature
{
    /**
     * Handle an incoming webhook request.
     *
     * @param string $provider  One of: paystack, flutterwave, generic
     */
    public function handle(Request $request, Closure $next, string $provider = 'generic'): Response
    {
        $provider = strtolower(trim($provider));
        $rawPayload = $request->getContent();
        $verified = false;
        $reason = null;

        switch ($provider) {
            case 'paystack':
                [$verified, $reason] = $this->verifyPaystack($request, $rawPayload);
                break;

            case 'flutterwave':
                [$verified, $reason] = $this->verifyFlutterwave($request);
                break;

            default:
                [$verified, $reason] = $this->verifyGeneric($request, $rawPayload, $provider);
                break;
        }

        $logContext = [
            'provider'   => $provider,
            'ip'         => $request->ip(),
            'route'      => $request->path(),
            'verified'   => $verified,
            'reason'     => $reason,
            'user_agent' => $request->userAgent(),
        ];

        if (!$verified) {
            Log::warning('Webhook signature verification failed', $logContext);

            return response()->json([
                'success'    => false,
                'message'    => 'Invalid webhook signature.',
                'error_code' => 'INVALID_WEBHOOK_SIGNATURE',
            ], 401);
        }

        Log::info('Webhook signature verified', $logContext);

        return $next($request);
    }

    /**
     * Verify Paystack webhook using X-Paystack-Signature (HMAC-SHA512).
     *
     * @return array{0: bool, 1: ?string}
     */
    protected function verifyPaystack(Request $request, string $rawPayload): array
    {
        $signature = $request->header('X-Paystack-Signature');
        $secret = config('fintech.paystack.webhook_secret')
            ?? config('fintech.paystack.secret_key')
            ?? config('services.paystack.webhook_secret')
            ?? config('services.paystack.secret_key')
            ?? env('PAYSTACK_WEBHOOK_SECRET')
            ?? env('PAYSTACK_SECRET_KEY');

        if (empty($secret)) {
            return [false, 'Paystack secret key is not configured'];
        }

        if (empty($signature)) {
            return [false, 'Missing X-Paystack-Signature header'];
        }

        $expected = hash_hmac('sha512', $rawPayload, (string) $secret);

        if (!hash_equals($expected, (string) $signature)) {
            return [false, 'Paystack HMAC-SHA512 signature mismatch'];
        }

        return [true, null];
    }

    /**
     * Verify Flutterwave webhook using verifi-hash header.
     *
     * @return array{0: bool, 1: ?string}
     */
    protected function verifyFlutterwave(Request $request): array
    {
        $signature = $request->header('verifi-hash');
        $secretHash = config('fintech.flutterwave.webhook_secret')
            ?? config('services.flutterwave.webhook_hash')
            ?? config('services.flutterwave.secret_hash')
            ?? env('FLUTTERWAVE_WEBHOOK_HASH')
            ?? env('FLUTTERWAVE_SECRET_HASH');

        if (empty($secretHash)) {
            return [false, 'Flutterwave webhook hash is not configured'];
        }

        if (empty($signature)) {
            return [false, 'Missing verifi-hash header'];
        }

        if (!hash_equals((string) $secretHash, (string) $signature)) {
            return [false, 'Flutterwave verifi-hash mismatch'];
        }

        return [true, null];
    }

    /**
     * Verify generic webhook using configurable HMAC header, algorithm, and secret.
     *
     * @return array{0: bool, 1: ?string}
     */
    protected function verifyGeneric(Request $request, string $rawPayload, string $provider): array
    {
        $headerName = config("services.{$provider}.webhook_header", config('services.webhooks.header', 'X-Webhook-Signature'));
        $algorithm  = config("services.{$provider}.webhook_algo", config('services.webhooks.algo', 'sha256'));
        $secret     = config("services.{$provider}.webhook_secret", config('services.webhooks.secret', env('WEBHOOK_SECRET')));

        if (empty($secret)) {
            return [false, "Webhook secret for provider '{$provider}' is not configured"];
        }

        $signature = $request->header($headerName);
        if (empty($signature)) {
            return [false, "Missing {$headerName} header"];
        }

        // Support optional "sha256=<hex>" prefix format
        $cleanSignature = str_contains($signature, '=')
            ? explode('=', $signature, 2)[1]
            : $signature;

        $expected = hash_hmac($algorithm, $rawPayload, (string) $secret);

        if (!hash_equals($expected, $cleanSignature)) {
            return [false, "Generic HMAC-{$algorithm} signature mismatch"];
        }

        return [true, null];
    }
}
