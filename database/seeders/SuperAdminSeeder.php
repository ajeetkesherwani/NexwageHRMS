<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Create or update the Super Admin login account.
     * Run: php artisan db:seed --class=SuperAdminSeeder
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'email' => 'superadmin@nexwage.com',
                'password' => Hash::make('12345678'),
                'contact_no' => '9999999999',
                'role_users_id' => 1,
                'company_id' => null,
                'is_active' => 1,
            ]
        );

        $adminRole = Role::where('id', 1)->orWhere('name', 'admin')->first();
        if ($adminRole) {
            $user->syncRoles([$adminRole]);
        }

        $this->command->info('Super Admin ready -> username: superadmin | password: 12345678');
    }
}
