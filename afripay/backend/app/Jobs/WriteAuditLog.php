<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * WriteAuditLog
 *
 * Asynchronous queue job that persists sanitized HTTP/security audit records
 * to the audit_logs table.
 */
class WriteAuditLog implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public array $payload)
    {
    }

    public function handle(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Log::info('Audit log (table unavailable)', $this->payload);
            return;
        }

        $action = ($this->payload['method'] ?? 'ACTION') . ' ' . ($this->payload['route'] ?? '');
        $columns = Schema::getColumnListing('audit_logs');

        $record = array_filter([
            'user_id'         => $this->payload['user_id'] ?? null,
            'action'          => $this->payload['action'] ?? trim($action),
            'entity_type'     => $this->payload['entity_type'] ?? null,
            'entity_id'       => $this->payload['entity_id'] ?? null,
            'ip_address'      => $this->payload['ip_address'] ?? null,
            'user_agent'      => substr((string) ($this->payload['user_agent'] ?? ''), 0, 500),
            'method'          => $this->payload['method'] ?? null,
            'route'           => $this->payload['route'] ?? null,
            'request_body'    => isset($this->payload['request_body']) ? json_encode($this->payload['request_body']) : null,
            'response_status' => $this->payload['response_status'] ?? null,
            'metadata'        => json_encode($this->payload),
            'old_values'      => isset($this->payload['old_values']) ? json_encode($this->payload['old_values']) : null,
            'new_values'      => isset($this->payload['new_values']) ? json_encode($this->payload['new_values']) : null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ], fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);

        DB::table('audit_logs')->insert($record);
    }
}
