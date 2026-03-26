<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class EmployeeRolePermissionsSeeder extends Seeder
{
    /**
     * Assign essential permissions to the Employee role
     * 
     * These are the core permissions that all employees should have
     * Run: php artisan db:seed --class=EmployeeRolePermissionsSeeder
     */
    public function run(): void
    {
        // Get or find the employee role
        $employeeRole = Role::where('name', 'employee')->first();
        
        if (!$employeeRole) {
            $this->command->error('Employee role not found! Please run RoleSeeder first.');
            return;
        }

        // Define essential permissions for employees
        $employeePermissions = [
            // Employee details (view only)
            'view-details-employee',
            
            // Timesheet and Attendance (view)
            'timesheet',
            'attendance',
            'view-attendance',
            
            // Organization (view only)
            'view-company',
            'view-department',
            'view-location',
            'view-designation',
            
            // Leave management (view)
            'leave',
            'view-holiday',
            
            // User profile access (minimal)
            'user',
            
            // Calendar access
            'view-calendar',
            
            // Announcements and policies
            'announcement',
            'policy',
        ];

        // Get only the permissions that actually exist in the database
        $existingPermissions = Permission::whereIn('name', $employeePermissions)
            ->pluck('name')
            ->toArray();

        // Assign permissions to employee role
        $employeeRole->syncPermissions($existingPermissions);

        $this->command->info('Employee role permissions assigned: ' . count($existingPermissions) . ' permissions');
        
        // Log which permissions were assigned
        if (count($existingPermissions) > 0) {
            $this->command->line('Assigned permissions:');
            foreach ($existingPermissions as $permission) {
                $this->command->line('  - ' . $permission);
            }
        }
    }
}
