<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The owner-decided RBAC matrix, expressed as "area.capability"
     * entries in role_permissions.permissions — the single source of
     * truth enforced by User::hasPermission() and the roleperm
     * middleware. Levels: read < write < approve; suffixes such as
     * ".delete", ".request", ".own" are fine-grained capabilities.
     * Admin holds '*' (implicit full access in code as well).
     *
     * @var array<string, array<int, string>>
     */
    protected array $matrix = [
        'admin' => ['*'],
        'manager' => [
            'dashboard.read',
            'rates.read', 'rates.write', 'rates.approve',
            'pos.read', 'pos.write', 'pos.approve',
            'returns.read', 'returns.request', 'returns.approve',
            'oldgold.read', 'oldgold.write', 'oldgold.approve',
            'products.read', 'products.write', 'products.delete',
            'inventory.read', 'inventory.write', 'inventory.delete',
            'stones.read', 'stones.write', 'stones.delete',
            'crm.read', 'crm.write', 'crm.loyalty', 'crm.campaign_send', 'crm.delete',
            'schemes.read', 'schemes.write', 'schemes.collect',
            'workshop.read', 'workshop.write', 'workshop.delete',
            'purchases.read', 'purchases.write', 'purchases.delete',
            'finance.read', 'finance.expense',
            'staff.read', 'staff.attendance',
            'branches.read',
            'approvals.decide',
            'reports.read',
        ],
        'cashier' => [
            'dashboard.read',
            'rates.read', 'rates.request',
            'pos.read', 'pos.write',
            'returns.read', 'returns.request',
            'oldgold.read', 'oldgold.write',
            'inventory.read',
            'crm.read', 'crm.create_customer',
            'schemes.read', 'schemes.collect',
            'workshop.read',
            'finance.read',
        ],
        'salesperson' => [
            'dashboard.read',
            'rates.read',
            'pos.read', 'pos.write',
            'returns.read', 'returns.request',
            'oldgold.read',
            'products.read',
            'inventory.read',
            'stones.read',
            'crm.read', 'crm.write',
            'schemes.read',
            'workshop.read', 'workshop.intake',
        ],
        'artisan' => [
            'rates.read',
            'inventory.read',
            'stones.read',
            'workshop.read', 'workshop.own',
        ],
        // No user holds this role; listed explicitly so it defaults to deny.
        'accountant' => [],
    ];

    /**
     * Legacy seeded values, restored on rollback.
     *
     * @var array<string, array<int, string>>
     */
    protected array $legacyMatrix = [
        'admin' => ['*'],
        'manager' => ['pos', 'inventory', 'rates', 'approvals', 'customers', 'reports', 'staff'],
        'cashier' => ['pos', 'customers', 'schemes', 'repairs'],
        'salesperson' => ['pos', 'customers', 'custom_orders'],
        'artisan' => ['manufacturing', 'repairs'],
        'accountant' => ['accounts', 'reports', 'purchases'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('role_permissions')) {
            return;
        }

        foreach ($this->matrix as $role => $permissions) {
            DB::table('role_permissions')->updateOrInsert(
                ['role' => $role],
                ['permissions' => json_encode($permissions), 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('role_permissions')) {
            return;
        }

        foreach ($this->legacyMatrix as $role => $permissions) {
            DB::table('role_permissions')->updateOrInsert(
                ['role' => $role],
                ['permissions' => json_encode($permissions), 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
};
