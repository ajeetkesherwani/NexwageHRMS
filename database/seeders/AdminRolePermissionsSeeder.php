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

        // Get all permissions
        $allPermissions = Permission::all()->pluck('name')->toArray();

        // Assign all permissions to admin role
        $adminRole->syncPermissions($allPermissions);

        $this->command->info('Admin role permissions assigned: ' . count($allPermissions) . ' permissions');
    }
}
