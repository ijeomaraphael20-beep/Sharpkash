<?php

namespace App\Services\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * SessionSecurityService
 *
 * Manages login telemetry, device fingerprinting, concurrent session anomaly
 * detection, password-change session revocation, and new-device login alerts.
 */
class SessionSecurityService
{
    protected const HISTORY_LIMIT = 50;
    protected const ACTIVE_SESSION_TTL = 86400; // 24 hours

    /**
     * Record a successful user login and check for new device or concurrent
     * sessions from a different location.
     *
     * @return array{
     *   device_fingerprint: string,
     *   is_new_device: bool,
     *   concurrent_location_anomaly: bool,
     *   location: string,
     *   recorded_at: string
     * }
     */
    public function recordLogin(object $user, Request $request, ?string $location = null): array
    {
        $ip          = (string) ($request->ip() ?? '0.0.0.0');
        $userAgent   = (string) ($request->userAgent() ?? 'unknown');
        $deviceId    = (string) $request->header('X-Device-Id', '');
        $fingerprint = $this->computeDeviceFingerprint($userAgent, $deviceId);
        $resolvedLoc = $location ?? $this->resolveLocationFromIp($ip);

        $historyKey = "security:login_history:{$user->id}";
        $history    = Cache::get($historyKey, []);

        $knownFingerprints = array_column($history, 'device_fingerprint');
        $isNewDevice       = !in_array($fingerprint, $knownFingerprints, true);

        // Check concurrent active sessions from a different location
        $activeKey = "security:active_sessions:{$user->id}";
        $activeSessions = Cache::get($activeKey, []);
        $concurrentAnomaly = false;

        foreach ($activeSessions as $session) {
            if (($session['location'] ?? '') !== '' && ($session['location'] ?? '') !== $resolvedLoc) {
                $concurrentAnomaly = true;
                break;
            }
        }

        $entry = [
            'device_fingerprint' => $fingerprint,
            'ip_address'         => $ip,
            'user_agent'         => substr($userAgent, 0, 255),
            'location'           => $resolvedLoc,
            'logged_in_at'       => now()->toIso8601String(),
        ];

        array_unshift($history, $entry);
        Cache::put($historyKey, array_slice($history, 0, self::HISTORY_LIMIT), 86400 * 90);

        $activeSessions[$fingerprint] = $entry;
        Cache::put($activeKey, $activeSessions, self::ACTIVE_SESSION_TTL);

        if ($isNewDevice) {
            $this->notifyNewDeviceLogin($user, $entry);
        }

        if ($concurrentAnomaly) {
            Log::warning('Concurrent session from new location detected', [
                'user_id'         => $user->id,
                'new_location'    => $resolvedLoc,
                'ip_address'      => $ip,
                'active_sessions' => count($activeSessions),
            ]);
        }

        return [
            'device_fingerprint'          => $fingerprint,
            'is_new_device'               => $isNewDevice,
            'concurrent_location_anomaly' => $concurrentAnomaly,
            'location'                    => $resolvedLoc,
            'recorded_at'                 => $entry['logged_in_at'],
        ];
    }

    /**
     * Retrieve recent login history for a user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLoginHistory(int|string $userId): array
    {
        return Cache::get("security:login_history:{$userId}", []);
    }

    /**
     * Retrieve active tracked sessions for a user.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getActiveSessions(int|string $userId): array
    {
        return Cache::get("security:active_sessions:{$userId}", []);
    }

    /**
     * Revoke all Sanctum API tokens, DB sessions, and active session caches
     * (called on password change, account compromise, or explicit "log out all devices").
     */
    public function revokeAllSessions(object $user, ?int $exceptTokenId = null): int
    {
        $revokedCount = 0;

        // 1. Revoke Laravel Sanctum personal access tokens
        if (method_exists($user, 'tokens')) {
            $query = $user->tokens();
            if ($exceptTokenId !== null) {
                $query->where('id', '!=', $exceptTokenId);
            }
            $revokedCount += (int) $query->delete();
        } elseif (Schema::hasTable('personal_access_tokens')) {
            $query = DB::table('personal_access_tokens')->where('tokenable_id', $user->id);
            if ($exceptTokenId !== null) {
                $query->where('id', '!=', $exceptTokenId);
            }
            $revokedCount += (int) $query->delete();
        }

        // 2. Delete web sessions from sessions table if present
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        // 3. Clear active session tracking cache
        Cache::forget("security:active_sessions:{$user->id}");

        Log::info('All user sessions revoked', [
            'user_id'         => $user->id,
            'revoked_tokens'  => $revokedCount,
            'except_token_id' => $exceptTokenId,
        ]);

        return $revokedCount;
    }

    /**
     * Compute a deterministic device fingerprint from user-agent and optional X-Device-Id header.
     */
    public function computeDeviceFingerprint(string $userAgent, string $deviceId = ''): string
    {
        $raw = $deviceId !== '' ? "dev:{$deviceId}" : "ua:{$userAgent}";

        return hash('sha256', $raw);
    }

    /**
     * Resolve approximate geolocation from an IP address.
     * Uses GeoIP header (e.g., Cloudflare CF-IPCountry) when available, with safe local fallback.
     */
    public function resolveLocationFromIp(string $ip): string
    {
        $cfCountry = request()->header('CF-IPCountry') ?? request()->header('X-Geo-Country');
        if (!empty($cfCountry)) {
            return strtoupper((string) $cfCountry);
        }

        if (in_array($ip, ['127.0.0.1', '::1'], true) || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
            return 'LOCAL';
        }

        // Default region label when external GeoIP database is not configured
        return config('fintech.default_country', 'NG');
    }

    /**
     * Notify the user of a login from an unrecognized device.
     */
    protected function notifyNewDeviceLogin(object $user, array $loginEntry): void
    {
        Log::info('New device login detected', [
            'user_id'    => $user->id,
            'ip_address' => $loginEntry['ip_address'],
            'location'   => $loginEntry['location'],
        ]);

        if (!Schema::hasTable('notifications')) {
            return;
        }

        $columns = Schema::getColumnListing('notifications');
        $row = array_filter([
            'user_id'    => $user->id,
            'type'       => 'new_device_login',
            'title'      => 'New Device Login Detected',
            'message'    => sprintf(
                'A login to your SharpKash account was detected from a new device (IP: %s, Location: %s). If this was not you, change your password immediately.',
                $loginEntry['ip_address'],
                $loginEntry['location']
            ),
            'data'       => json_encode($loginEntry),
            'created_at' => now(),
            'updated_at' => now(),
        ], fn ($v, $k) => in_array($k, $columns, true), ARRAY_FILTER_USE_BOTH);

        if (!empty($row)) {
            DB::table('notifications')->insert($row);
        }
    }
}
