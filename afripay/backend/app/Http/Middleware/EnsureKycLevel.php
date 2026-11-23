<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureKycLevel
 *
 * Parameterized middleware: kyc:1, kyc:2, kyc:3
 *
 * Checks the authenticated user's kyc_level against the required tier.
 * Returns HTTP 403 with clear upgrade instructions if insufficient.
 * Allows admins (super_admin / admin) to bypass KYC checks for testing/operations.
 */
class EnsureKycLevel
{
    /**
     * Upgrade instructions per KYC level.
     */
    protected const LEVEL_REQUIREMENTS = [
        1 => [
            'name'         => 'Tier 1 (Basic)',
            'requirements' => ['Verify your email address and phone number'],
            'upgrade_url'  => '/api/v1/kyc/submit',
        ],
        2 => [
            'name'         => 'Tier 2 (Intermediate)',
            'requirements' => ['Verify your BVN or NIN and provide your residential address'],
            'upgrade_url'  => '/api/v1/kyc/submit',
        ],
        3 => [
            'name'         => 'Tier 3 (Full)',
            'requirements' => ['Upload government-issued ID, proof of address, and complete liveness check'],
            'upgrade_url'  => '/api/v1/kyc/documents',
        ],
    ];

    /**
     * Handle an incoming request.
     *
     * @param int|string $requiredLevel Minimum KYC level required (1, 2, or 3)
     */
    public function handle(Request $request, Closure $next, int|string $requiredLevel = 1): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success'    => false,
                'message'    => 'Unauthenticated.',
                'error_code' => 'UNAUTHENTICATED',
            ], 401);
        }

        // Allow admin users to bypass KYC restrictions (useful for testing & admin ops)
        if ($this->isAdminUser($user)) {
            return $next($request);
        }

        $required = (int) $requiredLevel;
        $current  = (int) ($user->kyc_level ?? 0);

        if ($current < $required) {
            $meta = self::LEVEL_REQUIREMENTS[$required] ?? [
                'name'         => "Tier {$required}",
                'requirements' => ["Complete KYC verification for Tier {$required}"],
                'upgrade_url'  => '/api/v1/kyc/submit',
            ];

            return response()->json([
                'success'    => false,
                'message'    => "KYC Level {$required} ({$meta['name']}) is required to access this feature.",
                'error_code' => 'INSUFFICIENT_KYC_LEVEL',
                'data'       => [
                    'current_kyc_level'  => $current,
                    'required_kyc_level' => $required,
                    'required_tier'      => $meta['name'],
                    'upgrade_steps'      => $meta['requirements'],
                    'upgrade_endpoint'   => $meta['upgrade_url'],
                ],
            ], 403);
        }

        return $next($request);
    }

    /**
     * Determine whether the authenticated user has admin privileges to bypass KYC.
     */
    protected function isAdminUser(object $user): bool
    {
        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        if (isset($user->role) && in_array($user->role, ['super_admin', 'admin'], true)) {
            return true;
        }

        if (!empty($user->is_admin)) {
            return true;
        }

        return false;
    }
}
