<?php

namespace App\Http\Controllers\Api\V1\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessDepositWebhook;
use App\Jobs\ProcessTransferWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * PaystackWebhookController
 *
 * Handles incoming Paystack webhook notifications:
 * 1. Verifies X-Paystack-Signature header (HMAC-SHA512 of raw payload using secret key)
 * 2. Stores raw event in `webhook_events` table before processing
 * 3. Enforces idempotency so duplicate deliveries are safely skipped
 * 4. Dispatches ProcessDepositWebhook / ProcessTransferWebhook asynchronously
 * 5. Returns HTTP 200 immediately
 *
 * Required Environment Variables:
 *   PAYSTACK_WEBHOOK_SECRET (falls back to PAYSTACK_SECRET_KEY / PAYSTACK_TEST_SECRET_KEY)
 */
class PaystackWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('X-Paystack-Signature', '');

        if (! $this->isValidSignature($rawPayload, $signature)) {
            Log::warning('[Webhook:Paystack] Invalid signature rejected', [
                'ip' => $request->ip(),
                'has_signature' => $signature !== '',
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawPayload, true);

        if (! is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Malformed JSON payload'], 400);
        }

        $eventType = (string) ($payload['event'] ?? 'unknown');
        $eventData = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $reference = (string) ($eventData['reference'] ?? ($eventData['id'] ?? Str::uuid()->toString()));
        $eventKey = 'paystack:' . $eventType . ':' . $reference;

        // Check idempotency and persist raw webhook before dispatching jobs
        $webhookRecord = $this->recordWebhookEvent('paystack', $eventType, $eventKey, $reference, $signature, $payload);

        if ($webhookRecord['already_processed']) {
            Log::info('[Webhook:Paystack] Duplicate webhook skipped', [
                'event' => $eventType,
                'reference' => $reference,
            ]);

            return response()->json(['status' => 'ok', 'message' => 'Already processed'], 200);
        }

        $webhookEventId = $webhookRecord['id'];

        $normalizedPayload = [
            'provider' => 'paystack',
            'event' => $eventType,
            'reference' => $reference,
            'amount' => (int) ($eventData['amount'] ?? 0),
            'currency' => strtoupper((string) ($eventData['currency'] ?? 'NGN')),
            'status' => strtolower((string) ($eventData['status'] ?? '')),
            'metadata' => is_array($eventData['metadata'] ?? null) ? $eventData['metadata'] : [],
            'raw' => $eventData,
        ];

        match ($eventType) {
            'charge.success' => ProcessDepositWebhook::dispatch($normalizedPayload, $webhookEventId),
            'transfer.success', 'transfer.failed', 'transfer.reversed' => ProcessTransferWebhook::dispatch($normalizedPayload, $webhookEventId),
            default => Log::info('[Webhook:Paystack] Unhandled event type recorded', [
                'event' => $eventType,
                'reference' => $reference,
                'webhook_event_id' => $webhookEventId,
            ]),
        };

        return response()->json(['status' => 'ok'], 200);
    }

    /**
     * Verify HMAC-SHA512 signature against configured Paystack webhook secret.
     */
    protected function isValidSignature(string $rawPayload, string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        $sandbox = (bool) config('integrations.payment.paystack.sandbox', config('integrations.sandbox_mode', true));
        $secret = (string) config('integrations.payment.paystack.webhook_secret', '');

        if ($secret === '') {
            $secret = $sandbox
                ? (string) config('integrations.payment.paystack.test_secret_key', '')
                : (string) config('integrations.payment.paystack.secret_key', '');
        }

        if ($secret === '') {
            return false;
        }

        $computed = hash_hmac('sha512', $rawPayload, $secret);

        return hash_equals($computed, $signature);
    }

    /**
     * Persist raw webhook payload into `webhook_events` and check if already processed.
     *
     * @param  array<string, mixed> $payload
     * @return array{id: ?int, already_processed: bool}
     */
    protected function recordWebhookEvent(
        string $provider,
        string $eventType,
        string $eventKey,
        string $reference,
        string $signature,
        array $payload
    ): array {
        if (! Schema::hasTable('webhook_events')) {
            return ['id' => null, 'already_processed' => false];
        }

        $columns = Schema::getColumnListing('webhook_events');
        $hasIdempotencyCol = in_array('idempotency_key', $columns, true);
        $hasEventIdCol = in_array('event_id', $columns, true);
        $hasReferenceCol = in_array('reference', $columns, true);

        // Idempotency lookup
        $existingQuery = DB::table('webhook_events')->where('provider', $provider);
        if ($hasIdempotencyCol) {
            $existingQuery->where('idempotency_key', $eventKey);
        } elseif ($hasEventIdCol) {
            $existingQuery->where('event_id', $eventKey);
        } elseif ($hasReferenceCol) {
            $existingQuery->where('reference', $reference)->where('event_type', $eventType);
        }

        $existing = $existingQuery->first();

        if ($existing !== null) {
            $isProcessed = (isset($existing->status) && in_array($existing->status, ['processed', 'completed'], true))
                || (isset($existing->processed_at) && $existing->processed_at !== null);

            return [
                'id' => isset($existing->id) ? (int) $existing->id : null,
                'already_processed' => $isProcessed,
            ];
        }

        $now = now();
        $insertData = [];

        if (in_array('uuid', $columns, true)) {
            $insertData['uuid'] = (string) Str::uuid();
        }
        if (in_array('provider', $columns, true)) {
            $insertData['provider'] = $provider;
        }
        if ($hasIdempotencyCol) {
            $insertData['idempotency_key'] = $eventKey;
        }
        if ($hasEventIdCol) {
            $insertData['event_id'] = $eventKey;
        }
        if (in_array('event_type', $columns, true)) {
            $insertData['event_type'] = $eventType;
        } elseif (in_array('event', $columns, true)) {
            $insertData['event'] = $eventType;
        }
        if ($hasReferenceCol) {
            $insertData['reference'] = $reference;
        }
        if (in_array('signature', $columns, true)) {
            $insertData['signature'] = $signature;
        }
        if (in_array('payload', $columns, true)) {
            $insertData['payload'] = json_encode($payload);
        }
        if (in_array('status', $columns, true)) {
            $insertData['status'] = 'pending';
        }
        if (in_array('created_at', $columns, true)) {
            $insertData['created_at'] = $now;
        }
        if (in_array('updated_at', $columns, true)) {
            $insertData['updated_at'] = $now;
        }

        $id = DB::table('webhook_events')->insertGetId($insertData);

        return ['id' => (int) $id, 'already_processed' => false];
    }
}
