<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $roles = [
            [
                'name' => 'Super Administrator',
                'slug' => 'super_admin',
                'description' => 'Unrestricted access to all platform settings, financial controls, and compliance tools.',
                'is_system' => true,
            ],
            [
                'name' => 'Administrator',
                'slug' => 'admin',
                'description' => 'Operational administrator with user, transaction, and service management capabilities.',
                'is_system' => true,
            ],
            [
                'name' => 'Compliance Officer',
                'slug' => 'compliance_officer',
                'description' => 'Reviews KYC verifications, AML flags, sanctions alerts, and audit trails.',
                'is_system' => true,
            ],
            [
                'name' => 'Finance Officer',
                'slug' => 'finance_officer',
                'description' => 'Manages ledger reconciliation, withdrawals, crypto rates, and financial reports.',
                'is_system' => true,
            ],
            [
                'name' => 'Support Agent',
                'slug' => 'support_agent',
                'description' => 'Handles customer support tickets and basic account inquiries.',
                'is_system' => true,
            ],
            [
                'name' => 'Customer',
                'slug' => 'customer',
                'description' => 'Standard AfriPay consumer account.',
                'is_system' => true,
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                array_merge($role, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $permissions = [
            // Dashboard & Analytics
            ['name' => 'View Admin Dashboard', 'slug' => 'admin.dashboard.view', 'group' => 'dashboard', 'description' => 'Access admin analytics overview'],

            // User Management
            ['name' => 'View Users', 'slug' => 'users.view', 'group' => 'users', 'description' => 'List and inspect user accounts'],
            ['name' => 'Update Users', 'slug' => 'users.update', 'group' => 'users', 'description' => 'Edit user profile or status'],
            ['name' => 'Suspend Users', 'slug' => 'users.suspend', 'group' => 'users', 'description' => 'Suspend or ban user accounts'],
            ['name' => 'Manage Roles', 'slug' => 'roles.manage', 'group' => 'users', 'description' => 'Assign roles and permissions'],

            // KYC & Compliance
            ['name' => 'View KYC Submissions', 'slug' => 'kyc.view', 'group' => 'kyc', 'description' => 'View pending and historical KYC records'],
            ['name' => 'Approve KYC', 'slug' => 'kyc.approve', 'group' => 'kyc', 'description' => 'Approve or reject user KYC verifications'],
            ['name' => 'Review AML Flags', 'slug' => 'compliance.aml.review', 'group' => 'compliance', 'description' => 'Review and clear AML/fraud alerts'],

            // Financial & Transactions
            ['name' => 'View Transactions', 'slug' => 'transactions.view', 'group' => 'finance', 'description' => 'View all platform transactions'],
            ['name' => 'Reverse Transactions', 'slug' => 'transactions.reverse', 'group' => 'finance', 'description' => 'Reverse or refund eligible transactions'],
            ['name' => 'View Ledger', 'slug' => 'ledger.view', 'group' => 'finance', 'description' => 'Inspect double-entry ledger accounts and entries'],
            ['name' => 'Manage Reconciliations', 'slug' => 'reconciliation.manage', 'group' => 'finance', 'description' => 'Run and resolve provider reconciliations'],
            ['name' => 'Approve Withdrawals', 'slug' => 'withdrawals.approve', 'group' => 'finance', 'description' => 'Approve or process manual withdrawals'],

            // Crypto
            ['name' => 'Manage Crypto Assets', 'slug' => 'crypto.manage', 'group' => 'crypto', 'description' => 'Configure crypto assets, spreads, and rates'],

            // Flights, VTU & Bills
            ['name' => 'Manage Flights', 'slug' => 'flights.manage', 'group' => 'services', 'description' => 'View and manage flight bookings'],
            ['name' => 'Manage VTU & Bills', 'slug' => 'bills.manage', 'group' => 'services', 'description' => 'Manage telecom and bill providers'],

            // Support
            ['name' => 'View Support Tickets', 'slug' => 'support.view', 'group' => 'support', 'description' => 'View customer support tickets'],
            ['name' => 'Respond to Support Tickets', 'slug' => 'support.reply', 'group' => 'support', 'description' => 'Reply to and resolve support tickets'],

            // System & Audit
            ['name' => 'View Audit Logs', 'slug' => 'audit.view', 'group' => 'system', 'description' => 'Read immutable system audit logs'],
            ['name' => 'Manage Platform Settings', 'slug' => 'settings.manage', 'group' => 'system', 'description' => 'Update platform-wide configuration'],
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $permission['slug']],
                array_merge($permission, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $roleIds = DB::table('roles')->pluck('id', 'slug');
        $permissionIds = DB::table('permissions')->pluck('id', 'slug');

        $rolePermissions = [
            'super_admin' => $permissionIds->keys()->all(),
            'admin' => [
                'admin.dashboard.view',
                'users.view', 'users.update', 'users.suspend',
                'kyc.view', 'kyc.approve',
                'transactions.view', 'ledger.view',
                'crypto.manage', 'flights.manage', 'bills.manage',
                'support.view', 'support.reply',
                'audit.view',
            ],
            'compliance_officer' => [
                'admin.dashboard.view',
                'users.view', 'users.suspend',
                'kyc.view', 'kyc.approve',
                'compliance.aml.review',
                'transactions.view',
                'audit.view',
            ],
            'finance_officer' => [
                'admin.dashboard.view',
                'transactions.view', 'transactions.reverse',
                'ledger.view', 'reconciliation.manage', 'withdrawals.approve',
                'crypto.manage',
            ],
            'support_agent' => [
                'admin.dashboard.view',
                'users.view',
                'transactions.view',
                'kyc.view',
                'support.view', 'support.reply',
            ],
            'customer' => [],
        ];

        foreach ($rolePermissions as $roleSlug => $permSlugs) {
            $roleId = $roleIds[$roleSlug] ?? null;
            if (!$roleId) {
                continue;
            }
            foreach ($permSlugs as $permSlug) {
                $permId = $permissionIds[$permSlug] ?? null;
                if (!$permId) {
                    continue;
                }
                DB::table('permission_role')->updateOrInsert(
                    ['permission_id' => $permId, 'role_id' => $roleId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }
}
