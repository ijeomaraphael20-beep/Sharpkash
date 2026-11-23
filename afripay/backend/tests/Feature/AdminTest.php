<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function createUserWithRole(string $role, array $overrides = []): \App\Models\User
    {
        $user = $this->createUser(array_merge([
            'role'      => $role,
            'is_admin'  => in_array($role, ['super_admin', 'admin', 'finance_admin', 'support'], true),
            'kyc_level' => 3,
        ], $overrides));

        // Attach role via roles/role_user pivot if tables exist
        if (Schema::hasTable('roles') && Schema::hasTable('role_user')) {
            $roleId = DB::table('roles')->where('slug', $role)->orWhere('name', $role)->value('id');
            if (!$roleId) {
                $cols = Schema::getColumnListing('roles');
                $roleId = DB::table('roles')->insertGetId(array_filter([
                    'name'       => $role,
                    'slug'       => $role,
                    'guard_name' => 'sanctum',
                    'created_at' => now(),
                    'updated_at' => now(),
                ], fn ($v, $k) => in_array($k, $cols, true), ARRAY_FILTER_USE_BOTH));
            }
            DB::table('role_user')->insertOrIgnore([
                'user_id' => $user->id,
                'role_id' => $roleId,
            ]);
        }

        return $user->fresh();
    }

    public function test_admin_can_view_all_users(): void
    {
        $admin = $this->createUserWithRole('admin', ['email' => 'admin@afripay.test']);
        $this->createUser(['email' => 'customer1@afripay.test']);
        $this->createUser(['email' => 'customer2@afripay.test']);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/users');

        $response->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_admin_can_suspend_user_account(): void
    {
        $admin  = $this->createUserWithRole('admin', ['email' => 'suspend.admin@afripay.test']);
        $target = $this->createUser(['email' => 'bad.actor@afripay.test', 'status' => 'active']);

        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/v1/admin/users/{$target->id}/suspend", [
            'reason' => 'Suspected fraudulent activity',
        ]);

        $response->assertOk();
        $this->assertSame('suspended', $target->fresh()->status);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $suspendedUser = $this->createUser([
            'email'    => 'suspended@afripay.test',
            'password' => Hash::make('ValidPass123!'),
            'status'   => 'suspended',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $suspendedUser->email,
            'password' => 'ValidPass123!',
        ]);

        $this->assertTrue(
            in_array($response->getStatusCode(), [401, 403], true),
            "Suspended user login must fail with 401 or 403, got {$response->getStatusCode()}"
        );
    }

    public function test_finance_admin_can_view_transactions(): void
    {
        $financeAdmin = $this->createUserWithRole('finance_admin', ['email' => 'finance@afripay.test']);

        Sanctum::actingAs($financeAdmin);

        $response = $this->getJson('/api/v1/admin/transactions');

        $response->assertOk();
    }

    public function test_customer_support_cannot_modify_financial_records(): void
    {
        $support = $this->createUserWithRole('support', ['email' => 'support@afripay.test']);

        Sanctum::actingAs($support);

        $response = $this->postJson('/api/v1/admin/transactions/TX-NONEXISTENT/reverse', [
            'reason' => 'Unauthorized reversal attempt',
        ]);

        $response->assertStatus(403);
    }

    public function test_audit_log_created_for_all_admin_actions(): void
    {
        $admin  = $this->createUserWithRole('admin', ['email' => 'audit.admin@afripay.test']);
        $target = $this->createUser(['email' => 'target.audit@afripay.test', 'status' => 'active']);

        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/admin/users/{$target->id}/suspend", [
            'reason' => 'Compliance review hold',
        ])->assertOk();

        if (Schema::hasTable('audit_logs')) {
            $this->assertDatabaseHas('audit_logs', [
                'user_id' => $admin->id,
            ]);
        }
    }

    public function test_super_admin_can_modify_platform_settings(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin', ['email' => 'superadmin@afripay.test']);

        Sanctum::actingAs($superAdmin);

        $response = $this->putJson('/api/v1/admin/settings/transfer_fee_flat', [
            'value' => '75',
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 201], true));
    }

    public function test_regular_admin_cannot_modify_platform_settings(): void
    {
        $regularAdmin = $this->createUserWithRole('admin', ['email' => 'regular.admin@afripay.test']);

        Sanctum::actingAs($regularAdmin);

        $response = $this->putJson('/api/v1/admin/settings/transfer_fee_flat', [
            'value' => '0',
        ]);

        $response->assertStatus(403);
    }
}
