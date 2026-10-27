<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Separate permissions for pages that were only reachable through broad
 * permissions (customize-setting / view-payslip / company login), so they can be
 * granted one by one from Customize Setting > Roles & Access.
 *
 * Roles that can open these pages today get the new permissions, so nobody loses access.
 */
return new class extends Migration
{
    /** new permission => existing permissions whose roles should receive it */
    private array $grants = [
        // Customize Setting
        'view-payroll-components' => ['customize-setting'],
        'view-allowance-master' => ['customize-setting'],
        'view-perquisite-master' => ['customize-setting'],
        'view-attendance-policies' => ['customize-setting'],
        'view-ot-rules' => ['customize-setting'],
        // Payroll
        'view-automated-payroll-report' => ['view-payslip'],
        'view-deduction-preview' => ['customize-setting'],
        'view-pt-slabs' => ['customize-setting'],
        'view-tax-configuration' => ['customize-setting'],
    ];

    /** Shown in Roles & Access already but never created, so ticking them did nothing. */
    private array $missing = [
        'view-payroll-batch',
        'approve-overtime',
        'view-reimbursements',
        'view-expense_categories',
    ];

    /** Payroll admin pages were open to every branch (Company role) login. */
    private array $companyRolePermissions = [
        'view-deduction-preview',
        'view-pt-slabs',
        'view-tax-configuration',
        'view-automated-payroll-report',
    ];

    public function up(): void
    {
        $now = now();

        foreach (array_merge(array_keys($this->grants), $this->missing) as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $ids = DB::table('permissions')->pluck('id', 'name');

        foreach ($this->grants as $new => $sources) {
            $roleIds = DB::table('role_has_permissions')
                ->whereIn('permission_id', collect($sources)->map(fn ($s) => $ids[$s] ?? 0))
                ->pluck('role_id');

            $this->grant($ids[$new], $roleIds);
        }

        $companyRoleIds = DB::table('roles')->where('name', 'Company')->pluck('id');
        foreach ($this->companyRolePermissions as $name) {
            $this->grant($ids[$name], $companyRoleIds);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', array_keys($this->grants))->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function grant(int $permissionId, $roleIds): void
    {
        foreach ($roleIds->unique() as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }
    }
};
