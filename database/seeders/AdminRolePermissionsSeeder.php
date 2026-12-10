<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminRolePermissionsSeeder extends Seeder
{
    /**
     * Assign all permissions to the Admin role
     * 
     * Run: php artisan db:seed --class=AdminRolePermissionsSeeder
     */
    public function run(): void
    {
        // Get or find the admin role
        $adminRole = Role::where('name', 'admin')->first();
        
        if (!$adminRole) {
            $this->command->error('Admin role not found! Please run RoleSeeder first.');
            return;
        }

        // Get all permission IDs
        $allPermissionIds = Permission::where('guard_name', 'web')->pluck('id')->unique()->values()->all();

        // Assign all permissions to admin role
        $adminRole->permissions()->sync($allPermissionIds);

        // Also assign all permissions to Company (branch admin) role if present
        $companyRole = Role::where('id', 11)->orWhere('name', 'Company')->first();
        if ($companyRole) {
            $companyRole->permissions()->sync($allPermissionIds);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command->info('Admin & Company role permissions assigned: ' . count($allPermissionIds) . ' permissions');
    }
}
