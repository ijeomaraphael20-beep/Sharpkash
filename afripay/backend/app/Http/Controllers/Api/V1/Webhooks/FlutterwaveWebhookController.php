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
 * FlutterwaveWebhookController
 *
 * Handles incoming Flutterwave v3 webhook notifications:
 * 1. Verifies `verif-hash` header against FLUTTERWAVE_WEBHOOK_HASH using constant-time comparison
 * 2. Persists raw webhook in `webhook_events` table before processing
 * 3. Checks idempotency to skip already-processed events
 * 4. Dispatches ProcessDepositWebhook / ProcessTransferWebhook asynchronously
 * 5. Returns HTTP 200 immediately
 *
 * Required Environment Variables:
 *   FLUTTERWAVE_WEBHOOK_HASH (or FLUTTERWAVE_WEBHOOK_SECRET)
 */
class FlutterwaveWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $signature = (string) $request->header('verif-hash', '');

        if (! $this->isValidSignature($signature)) {
            Log::warning('[Webhook:Flutterwave] Invalid verif-hash rejected', [
                'ip' => $request->ip(),
                'has_signature' => $signature !== '',
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid webhook signature'], 401);
        }

        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Malformed JSON payload'], 400);
        }

        $eventType = (string) ($payload['event'] ?? 'unknown');
        $eventData = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $reference = (string) ($eventData['tx_ref'] ?? $eventData['reference'] ?? ($eventData['id'] ?? Str::uuid()->toString()));
        $eventKey = 'flutterwave:' . $eventType . ':' . $reference;

        $webhookRecord = $this->recordWebhookEvent('flutterwave', $eventType, $eventKey, $reference, $signature, $payload);

        if ($webhookRecord['already_processed']) {
            Log::info('[Webhook:Flutterwave] Duplicate webhook skipped', [
                'event' => $eventType,
                'reference' => $reference,
            ]);

            return response()->json(['status' => 'ok', 'message' => 'Already processed'], 200);
        }

        $webhookEventId = $webhookRecord['id'];
        $rawStatus = strtolower((string) ($eventData['status'] ?? ''));

        // Flutterwave reports major units; convert to minor units (kobo/cents) for consistency
        $amountMajor = (float) ($eventData['amount'] ?? 0);
        $amountMinor = (int) round($amountMajor * 100);

        $normalizedPayload = [
            'provider' => 'flutterwave',
            'event' => $eventType,
            'reference' => $reference,
            'provider_id' => isset($eventData['id']) ? (string) $eventData['id'] : null,
            'amount' => $amountMinor,
            'amount_major' => $amountMajor,
            'currency' => strtoupper((string) ($eventData['currency'] ?? 'NGN')),
            'status' => $rawStatus,
            'metadata' => is_array($eventData['meta'] ?? null) ? $eventData['meta'] : [],
            'raw' => $eventData,
        ];

        if ($eventType === 'charge.completed' && in_array($rawStatus, ['successful', 'success'], true)) {
            ProcessDepositWebhook::dispatch($normalizedPayload, $webhookEventId);
        } elseif ($eventType === 'transfer.completed') {
            $normalizedPayload['event'] = in_array($rawStatus, ['successful', 'success'], true)
                ? 'transfer.success'
                : 'transfer.failed';
            ProcessTransferWebhook::dispatch($normalizedPayload, $webhookEventId);
        } else {
            Log::info('[Webhook:Flutterwave] Event recorded without async action', [
                'event' => $eventType,
                'status' => $rawStatus,
                'reference' => $reference,
                'webhook_event_id' => $webhookEventId,
            ]);
        }

        return response()->json(['status' => 'ok'], 200);
    }

    protected function isValidSignature(string $signature): bool
    {
        if ($signature === '') {
            return false;
        }

        $expectedHash = (string) config('integrations.payment.flutterwave.webhook_hash', '');

        if ($expectedHash === '') {
            return false;
        }

        return hash_equals($expectedHash, $signature);
    }

    /**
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
