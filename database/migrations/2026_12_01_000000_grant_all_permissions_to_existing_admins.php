<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Grant all web permissions to the existing Super Admin ('admin') role and
 * Branch/Company Admin ('Company', id=11) role so all already-created admin
 * accounts have full permissions immediately.
 */
return new class extends Migration
{
    public function up(): void
    {
        $allPermissionIds = Permission::where('guard_name', 'web')
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        if (!empty($allPermissionIds)) {
            $roles = Role::whereIn('name', ['admin', 'Company'])->get();
            foreach ($roles as $role) {
                $role->permissions()->sync($allPermissionIds);
            }
        }

        // Ensure existing admin (role_users_id=1) and company branch admin (role_users_id=11)
        // users have their corresponding Spatie role synced if they don't already have a role.
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            User::where('role_users_id', 1)->get()->each(function (User $user) use ($adminRole) {
                if (!$user->hasRole($adminRole)) {
                    $user->assignRole($adminRole);
                }
            });
        }

        $companyRole = Role::where('id', 11)->orWhere('name', 'Company')->first();
        if ($companyRole) {
            User::where('role_users_id', 11)->get()->each(function (User $user) use ($companyRole) {
                if ($user->roles()->count() === 0) {
                    $user->assignRole($companyRole);
                }
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Non-destructive: do not strip existing admin permissions on rollback.
    }
};
